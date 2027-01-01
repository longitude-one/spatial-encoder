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

/**
 * Formats a non-empty SQL Server WKT position in X Y [Z [M]] order.
 *
 * @internal
 */
final class WktPosition
{
    /**
     * Reserve the elevation slot for a measure-only coordinate.
     *
     * @param PointInterface $point point or vertex to encode
     *
     * @throws UnsupportedDimensionException         when a declared Z or M is absent
     * @throws UnsupportedGeometryStructureException when the position cannot be represented
     */
    public function write(PointInterface $point): string
    {
        $ordinateX = $point->getX();
        $ordinateY = $point->getY();
        if (null === $ordinateX || null === $ordinateY) {
            throw new UnsupportedGeometryStructureException('A SQL Server WKT position requires both X and Y coordinates.');
        }
        if (SpatialModelEnum::GEOGRAPHY === $point->getFamily() && (abs($ordinateX) > 15069 || abs($ordinateY) > 90)) {
            throw new UnsupportedGeometryStructureException('Coordinates exceed the SQL Server Geography longitude or latitude range.');
        }

        $text = $this->number($ordinateX).' '.$this->number($ordinateY);
        $dimension = $point->getDimension();
        if ($dimension->hasZ()) {
            $text .= ' '.$this->number($point->getZ());
        }
        if ($dimension->hasM()) {
            $text .= ($dimension->hasZ() ? ' ' : ' NULL ').$this->number($point->getM());
        }

        return $text;
    }

    /**
     * Use a locale-independent round-trip decimal even with low serialize_precision.
     *
     * @param float|int|null $value ordinate to format
     *
     * @throws UnsupportedDimensionException         when the ordinate is absent
     * @throws UnsupportedGeometryStructureException when the ordinate cannot fit in a finite double
     */
    private function number(float|int|null $value): string
    {
        if (null === $value) {
            throw new UnsupportedDimensionException('SQL Server WKT requires every declared Z and M ordinate.');
        }
        if (!is_finite($value) || (\is_int($value) && (int) (float) $value !== $value)) {
            throw new UnsupportedGeometryStructureException('SQL Server WKT coordinates must be representable as finite doubles.');
        }

        $text = json_encode($value, \JSON_THROW_ON_ERROR);

        return (float) $text === (float) $value ? $text : \sprintf('%.17H', $value);
    }
}
