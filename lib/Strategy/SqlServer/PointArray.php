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

use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedGeometryStructureException;
use LongitudeOne\SpatialTypes\Interfaces\PointInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Accumulates separate arrays for horizontal, Z, and M ordinates.
 *
 * @internal
 */
final class PointArray
{
    private int $count = 0;

    private string $elevations = '';

    private string $horizontal = '';

    private string $measures = '';

    /**
     * Capture the spatial family and coordinate dimension of the value.
     *
     * @param SpatialInterface $root root spatial object
     */
    public function __construct(private readonly SpatialInterface $root)
    {
    }

    /**
     * Append a non-empty point to the coordinate arrays.
     *
     * @param PointInterface $point the point to append
     *
     * @throws UnsupportedDimensionException         when an ordinate is missing
     * @throws UnsupportedGeometryStructureException when a coordinate cannot be represented
     */
    public function append(PointInterface $point): void
    {
        $ordinateX = $point->getX();
        $ordinateY = $point->getY();
        if (null === $ordinateX || null === $ordinateY) {
            throw new UnsupportedGeometryStructureException('SQL Server native points require both X and Y coordinates.');
        }

        $this->horizontal .= $this->horizontalPair($this->asDouble($ordinateX), $this->asDouble($ordinateY));
        $dimension = $this->root->getDimension();
        $this->elevations .= $dimension->hasZ() ? $this->ordinate($point->getZ()) : '';
        $this->measures .= $dimension->hasM() ? $this->ordinate($point->getM()) : '';
        ++$this->count;
    }

    /**
     * Return the number of points written so far.
     */
    public function count(): int
    {
        return $this->count;
    }

    /**
     * Return the arrays in wire order without the point count.
     */
    public function encode(): string
    {
        return $this->horizontal.$this->elevations.$this->measures;
    }

    /**
     * Convert to a finite double without losing integer precision.
     *
     * @param float|int $value ordinate to convert
     *
     * @throws UnsupportedGeometryStructureException when the ordinate cannot be represented
     */
    private function asDouble(float|int $value): float
    {
        $double = (float) $value;
        if (!is_finite($double) || (\is_int($value) && (int) $double !== $value)) {
            throw new UnsupportedGeometryStructureException('SQL Server native coordinates must be representable as finite doubles.');
        }

        return $double;
    }

    /**
     * Write the horizontal coordinate pair in native family order.
     *
     * @param float $ordinateX X or longitude
     * @param float $ordinateY Y or latitude
     *
     * @throws UnsupportedGeometryStructureException when Geography coordinates exceed the native bounds
     */
    private function horizontalPair(float $ordinateX, float $ordinateY): string
    {
        if (SpatialModelEnum::GEOMETRY === $this->root->getFamily()) {
            return pack('ee', $ordinateX, $ordinateY);
        }

        if (abs($ordinateX) > 15069 || abs($ordinateY) > 90) {
            throw new UnsupportedGeometryStructureException('Coordinates exceed the SQL Server Geography longitude or latitude range.');
        }

        return pack('ee', $ordinateY, $ordinateX);
    }

    /**
     * Write a present Z or M ordinate.
     *
     * @param float|int|null $value ordinate to write
     *
     * @throws UnsupportedDimensionException         when the ordinate is absent
     * @throws UnsupportedGeometryStructureException when the ordinate cannot be represented
     */
    private function ordinate(float|int|null $value): string
    {
        if (null === $value) {
            throw new UnsupportedDimensionException('SQL Server native encoding requires all declared Z and M ordinates to be present.');
        }

        return pack('e', $this->asDouble($value));
    }
}
