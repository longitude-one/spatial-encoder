<?php

/*
 * This file is part of the LongitudeOne Spatial project.
 *
 * Copyright (c) 2026-2027 Alexandre Tranchant <alexandre.tranchant@gmail.com>
 *
 * See LICENSE for copyright and license information.
 *
 */

declare(strict_types=1);

namespace LongitudeOne\SpatialEncoder\Strategy\SqlServer;

use LongitudeOne\SpatialCore\Enum\GeometryTypeEnum;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedGeometryStructureException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialTypes\Interfaces\CollectionInterface;
use LongitudeOne\SpatialTypes\Interfaces\LineStringInterface;
use LongitudeOne\SpatialTypes\Interfaces\MultiLineStringInterface;
use LongitudeOne\SpatialTypes\Interfaces\MultiPointInterface;
use LongitudeOne\SpatialTypes\Interfaces\MultiPolygonInterface;
use LongitudeOne\SpatialTypes\Interfaces\PointInterface;
use LongitudeOne\SpatialTypes\Interfaces\PolygonInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Writes one SQL Server WKT value, retaining empty members at every depth.
 *
 * @internal
 */
final class WktEncoder
{
    /** @var array<int, true> Collections on the current recursion path. */
    private array $ancestors = [];

    private readonly WktPosition $position;

    /**
     * Keep all members in the root dimension, family and spatial reference.
     *
     * @param SpatialInterface $root spatial object to encode
     */
    public function __construct(private readonly SpatialInterface $root)
    {
        $this->position = new WktPosition();
    }

    /**
     * Write the complete value with a type name.
     *
     * @throws UnsupportedSpatialTypeException       when a type is unsupported
     * @throws UnsupportedGeometryStructureException when the structure or an ordinate cannot be represented
     * @throws UnsupportedDimensionException         when dimensions or declared ordinates are inconsistent
     */
    public function encode(): string
    {
        return $this->geometry($this->root);
    }

    /**
     * Check each member, including rings, vertices and empty shapes.
     *
     * @param SpatialInterface $member spatial member
     */
    private function assertCompatible(SpatialInterface $member): void
    {
        if ($this->root->getDimension() !== $member->getDimension()) {
            throw new UnsupportedDimensionException('SQL Server WKT requires the same dimension for every member.');
        }
        if ($this->root->getFamily() !== $member->getFamily() || !$this->root->getSpatialReference()->equals($member->getSpatialReference())) {
            throw new UnsupportedGeometryStructureException('SQL Server WKT members must share the root family and spatial reference.');
        }
    }

    /**
     * Write a shape without its type name, as required inside a multi-geometry.
     *
     * @param SpatialInterface $shape spatial object to encode
     */
    private function body(SpatialInterface $shape): string
    {
        $type = $shape->getType();

        return match (true) {
            GeometryTypeEnum::POINT === $type && $shape instanceof PointInterface => [] === $shape->toArray() ? 'EMPTY' : '('.$this->position->write($shape).')',
            GeometryTypeEnum::LINESTRING === $type && $shape instanceof LineStringInterface => $this->line($shape->getPoints()),
            GeometryTypeEnum::POLYGON === $type && $shape instanceof PolygonInterface => $this->polygon($shape),
            GeometryTypeEnum::MULTIPOINT === $type && $shape instanceof MultiPointInterface => $this->members($shape->getPoints(), GeometryTypeEnum::POINT),
            GeometryTypeEnum::MULTILINESTRING === $type && $shape instanceof MultiLineStringInterface => $this->members($shape->getLineStrings(), GeometryTypeEnum::LINESTRING),
            GeometryTypeEnum::MULTIPOLYGON === $type && $shape instanceof MultiPolygonInterface => $this->members($shape->getPolygons(), GeometryTypeEnum::POLYGON),
            GeometryTypeEnum::GEOMETRYCOLLECTION === $type && $shape instanceof CollectionInterface => $this->collection($shape),
            default => throw new UnsupportedSpatialTypeException(\sprintf('SQL Server WKT does not support %s (%s).', $type->value, $shape::class)),
        };
    }

    /**
     * Reject recursive references while allowing repeated sibling objects.
     *
     * @param CollectionInterface $collection heterogeneous collection
     */
    private function collection(CollectionInterface $collection): string
    {
        $objectId = spl_object_id($collection);
        if (isset($this->ancestors[$objectId])) {
            throw new UnsupportedGeometryStructureException('SQL Server WKT cannot represent a cyclic collection.');
        }

        $this->ancestors[$objectId] = true;
        $body = $this->members($collection->getElements());
        unset($this->ancestors[$objectId]);

        return $body;
    }

    /**
     * Write a typed root or GeometryCollection member without ISO dimension markers.
     *
     * @param SpatialInterface $shape spatial object to encode
     */
    private function geometry(SpatialInterface $shape): string
    {
        return strtoupper($shape->getType()->value).' '.$this->body($shape);
    }

    /**
     * Write a line or ring. An empty point cannot stand for a vertex.
     *
     * @param PointInterface[] $points vertices in input order
     */
    private function line(array $points): string
    {
        if (1 === \count($points)) {
            throw new UnsupportedGeometryStructureException('A SQL Server LineString must be empty or have at least two points.');
        }

        $positions = [];
        foreach ($points as $point) {
            if (!$point instanceof PointInterface || GeometryTypeEnum::POINT !== $point->getType()) {
                throw new UnsupportedGeometryStructureException('Every SQL Server line or ring vertex must be a Point.');
            }

            $this->assertCompatible($point);
            $positions[] = $this->position->write($point);
        }

        return $this->sequence($positions);
    }

    /**
     * Preserve the order and type grammar of collection members, including empties.
     *
     * @param SpatialInterface[] $members      ordered members
     * @param ?GeometryTypeEnum  $requiredType element type for a homogeneous collection
     */
    private function members(array $members, ?GeometryTypeEnum $requiredType = null): string
    {
        $parts = [];
        foreach ($members as $member) {
            if (!$member instanceof SpatialInterface || (null !== $requiredType && $requiredType !== $member->getType())) {
                throw new UnsupportedGeometryStructureException('Unexpected member type in a SQL Server collection.');
            }

            $this->assertCompatible($member);
            $parts[] = null === $requiredType ? $this->geometry($member) : $this->body($member);
        }

        return $this->sequence($parts);
    }

    /**
     * Keep the shell and holes in their original order and orientation.
     *
     * @param PolygonInterface $polygon polygon to encode
     */
    private function polygon(PolygonInterface $polygon): string
    {
        $rings = [];
        foreach ($polygon->getRings() as $ring) {
            if (!$ring instanceof LineStringInterface || GeometryTypeEnum::LINESTRING !== $ring->getType()) {
                throw new UnsupportedGeometryStructureException('A SQL Server polygon ring must be a LineString.');
            }

            $this->assertCompatible($ring);
            $points = array_values($ring->getPoints());
            if (\count($points) < 4) {
                throw new UnsupportedGeometryStructureException('A SQL Server ring must have at least four points.');
            }

            $rings[] = $this->line($points);
            $first = $points[0];
            $last = $points[\count($points) - 1];
            if ($first->getX() != $last->getX() || $first->getY() != $last->getY()) {
                throw new UnsupportedGeometryStructureException('A SQL Server ring must close in X and Y.');
            }
        }

        return $this->sequence($rings);
    }

    /**
     * Emit an empty body only when the sequence contains no members.
     *
     * @param string[] $parts encoded components in order
     */
    private function sequence(array $parts): string
    {
        return [] === $parts ? 'EMPTY' : '('.implode(', ', $parts).')';
    }
}
