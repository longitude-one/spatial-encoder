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

namespace LongitudeOne\SpatialEncoder\Strategy;

use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedGeometryStructureException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialEncoder\Strategy\SqlServer\WktEncoder;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Writes the text argument of SQL Server's Geometry and Geography STGeomFromText constructors.
 */
final class SqlServerWktEncoderStrategy implements StrategyInterface
{
    /**
     * Encode one spatial value without an SRID prefix or dimension markers.
     *
     * @param SpatialInterface $spatial the spatial object to encode
     *
     * @throws UnsupportedSpatialTypeException       when a type is outside the SQL Server profile
     * @throws UnsupportedGeometryStructureException when the structure or an ordinate cannot be represented
     * @throws UnsupportedDimensionException         when dimensions or declared ordinates are inconsistent
     */
    public function encode(SpatialInterface $spatial): string
    {
        return new WktEncoder($spatial)->encode();
    }
}
