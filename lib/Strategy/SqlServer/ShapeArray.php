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
 * Builds the native figure and shape tables in depth-first order.
 *
 * @internal
 */
final class ShapeArray
{
    private const int EXTERIOR_RING = 2;

    private const int INTERIOR_RING = 0;

    private const int MAX_OFFSET = 2_147_483_647;

    private const int NO_OFFSET = -1;

    private const int STROKE = 1;

    /** @var array<int, true> */
    private array $ancestors = [];

    private int $figureCount = 0;

    private string $figures = '';

    /** @var array<int, string> */
    private array $shapes = [];

    /**
     * Keep figure point offsets relative to the shared point array.
     *
     * @param SpatialInterface $root   root spatial object
     * @param PointArray       $points coordinate arrays
     */
    public function __construct(private readonly SpatialInterface $root, private readonly PointArray $points)
    {
    }

    /**
     * Append one shape and all its descendants.
     *
     * @param SpatialInterface $shape  shape to append
     * @param int              $parent index of the parent shape
     *
     * @throws UnsupportedDimensionException         when dimensions or ordinates are inconsistent
     * @throws UnsupportedGeometryStructureException when the shape hierarchy cannot be represented
     * @throws UnsupportedSpatialTypeException       when a type is outside the native V1 profile
     */
    public function append(SpatialInterface $shape, int $parent = self::NO_OFFSET): void
    {
        $this->assertCompatible($shape);
        $objectId = spl_object_id($shape);
        if (isset($this->ancestors[$objectId])) {
            throw new UnsupportedGeometryStructureException('SQL Server native shape hierarchies cannot contain cycles.');
        }

        $shapeOffset = \count($this->shapes);
        $this->assertOffset($shapeOffset);
        $this->shapes[] = '';
        $this->ancestors[$objectId] = true;

        $firstFigure = $this->figureCount;
        $type = $this->appendBody($shape, $shapeOffset);
        $figureOffset = $firstFigure === $this->figureCount ? self::NO_OFFSET : $firstFigure;
        $this->shapes[$shapeOffset] = pack('VVC', $parent, $figureOffset, $type);
        unset($this->ancestors[$objectId]);
    }

    /**
     * Return both tables with their element counts.
     */
    public function encode(): string
    {
        return pack('V', $this->figureCount).$this->figures
            .pack('V', \count($this->shapes)).implode('', $this->shapes);
    }

    /**
     * Write the figures or members and return the native type code.
     *
     * @param SpatialInterface $shape  shape to serialize
     * @param int              $parent shape index used as the parent for children
     */
    private function appendBody(SpatialInterface $shape, int $parent): int
    {
        return match (true) {
            GeometryTypeEnum::POINT === $shape->getType() && $shape instanceof PointInterface => $this->appendPoint($shape),
            GeometryTypeEnum::LINESTRING === $shape->getType() && $shape instanceof LineStringInterface => $this->appendLine($shape),
            GeometryTypeEnum::POLYGON === $shape->getType() && $shape instanceof PolygonInterface => $this->appendPolygon($shape),
            GeometryTypeEnum::MULTIPOINT === $shape->getType() && $shape instanceof MultiPointInterface => $this->appendCollection($shape->getPoints(), $parent, 4, GeometryTypeEnum::POINT),
            GeometryTypeEnum::MULTILINESTRING === $shape->getType() && $shape instanceof MultiLineStringInterface => $this->appendCollection($shape->getLineStrings(), $parent, 5, GeometryTypeEnum::LINESTRING),
            GeometryTypeEnum::MULTIPOLYGON === $shape->getType() && $shape instanceof MultiPolygonInterface => $this->appendCollection($shape->getPolygons(), $parent, 6, GeometryTypeEnum::POLYGON),
            GeometryTypeEnum::GEOMETRYCOLLECTION === $shape->getType() && $shape instanceof CollectionInterface => $this->appendCollection($shape->getElements(), $parent, 7),
            default => throw new UnsupportedSpatialTypeException(\sprintf('SQL Server native V1 does not support %s (%s).', $shape->getType()->value, $shape::class)),
        };
    }

    /**
     * Append the ordered members of a collection.
     *
     * @param SpatialInterface[] $members    spatial members in order
     * @param int                $parent     collection shape index
     * @param int                $wireType   native collection type code
     * @param ?GeometryTypeEnum  $memberType required member type of a multi-geometry
     */
    private function appendCollection(array $members, int $parent, int $wireType, ?GeometryTypeEnum $memberType = null): int
    {
        foreach ($members as $member) {
            if (null !== $memberType && $memberType !== $member->getType()) {
                throw new UnsupportedGeometryStructureException('Unexpected member type in a SQL Server native multi-geometry.');
            }

            $this->append($member, $parent);
        }

        return $wireType;
    }

    /**
     * Write a figure that starts at the next point index.
     *
     * @param PointInterface[] $points    figure points in order
     * @param int              $attribute native stroke or ring attribute
     */
    private function appendFigure(array $points, int $attribute): void
    {
        $this->assertOffset($this->figureCount);
        $this->assertOffset($this->points->count());
        $this->figures .= pack('CV', $attribute, $this->points->count());
        ++$this->figureCount;

        foreach ($points as $point) {
            $this->assertCompatible($point);
            $this->points->append($point);
        }

        if ($this->points->count() > self::MAX_OFFSET) {
            throw new UnsupportedGeometryStructureException('SQL Server native point count exceeds the supported range.');
        }
    }

    /**
     * Write the stroke of a non-empty LineString.
     *
     * @param LineStringInterface $line line to serialize
     */
    private function appendLine(LineStringInterface $line): int
    {
        $points = $line->getPoints();
        if (1 === \count($points)) {
            throw new UnsupportedGeometryStructureException('A SQL Server native LineString must be empty or have at least two points.');
        }
        if ([] !== $points) {
            $this->appendFigure($points, self::STROKE);
        }

        return 2;
    }

    /**
     * Write the stroke of a non-empty Point.
     *
     * @param PointInterface $point point to serialize
     */
    private function appendPoint(PointInterface $point): int
    {
        if ([] !== $point->toArray()) {
            $this->appendFigure([$point], self::STROKE);
        }

        return 1;
    }

    /**
     * Write the shell followed by its holes in input order.
     *
     * @param PolygonInterface $polygon polygon to serialize
     */
    private function appendPolygon(PolygonInterface $polygon): int
    {
        $attribute = self::EXTERIOR_RING;
        foreach ($polygon->getRings() as $ring) {
            $this->assertCompatible($ring);
            $points = array_values($ring->getPoints());
            $this->assertClosedRing($points);
            $this->appendFigure($points, $attribute);
            $attribute = self::INTERIOR_RING;
        }

        return 3;
    }

    /**
     * Require enough positions and horizontal closure for each ring.
     *
     * @param PointInterface[] $points points of the ring
     */
    private function assertClosedRing(array $points): void
    {
        if (\count($points) < 4) {
            throw new UnsupportedGeometryStructureException('A SQL Server native ring must have at least four points.');
        }

        $first = $points[0];
        $last = $points[\count($points) - 1];
        if ($first->getX() != $last->getX() || $first->getY() != $last->getY()) {
            throw new UnsupportedGeometryStructureException('A SQL Server native ring must close in X and Y.');
        }
    }

    /**
     * Check the dimension, family and reference shared by the root and a member.
     *
     * @param SpatialInterface $member shape or figure member
     */
    private function assertCompatible(SpatialInterface $member): void
    {
        if ($this->root->getDimension() !== $member->getDimension()) {
            throw new UnsupportedDimensionException('A SQL Server native value requires a single dimension for every member.');
        }
        if ($this->root->getFamily() !== $member->getFamily() || !$this->root->getSpatialReference()->equals($member->getSpatialReference())) {
            throw new UnsupportedGeometryStructureException('SQL Server native members must share the root family and spatial reference.');
        }
    }

    /**
     * Keep signed offsets and array cardinalities in range.
     *
     * @param int $offset index of the entry about to be appended
     */
    private function assertOffset(int $offset): void
    {
        if ($offset >= self::MAX_OFFSET) {
            throw new UnsupportedGeometryStructureException('SQL Server native array count or offset exceeds the supported range.');
        }
    }
}
