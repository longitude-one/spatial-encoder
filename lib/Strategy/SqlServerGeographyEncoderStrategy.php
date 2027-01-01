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

use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedGeometryStructureException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialEncoder\Strategy\SqlServer\NativeEncoder;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Encodes Geography objects to SQL Server native version 1 bytes.
 */
final class SqlServerGeographyEncoderStrategy implements StrategyInterface
{
    /**
     * Encode a spatial object as raw SQL Server Geography bytes.
     *
     * @param SpatialInterface $spatial the spatial object to encode
     *
     * @throws UnsupportedSpatialTypeException       when the type or family is unsupported
     * @throws UnsupportedGeometryStructureException when the value cannot be represented
     * @throws UnsupportedDimensionException         when the value has missing or inconsistent ordinates
     */
    public function encode(SpatialInterface $spatial): string
    {
        return new NativeEncoder(SpatialModelEnum::GEOGRAPHY)->encode($spatial);
    }
}
