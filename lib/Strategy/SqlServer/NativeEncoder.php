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
use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedGeometryStructureException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Writes the header and payload defined by MS-SSCLRT §§ 2.1.1–2.1.7.
 *
 * @internal
 */
final readonly class NativeEncoder
{
    private const int HAS_M = 0x02;

    private const int HAS_Z = 0x01;

    private const int IS_VALID = 0x04;

    private const int SINGLE_LINE_SEGMENT = 0x10;

    private const int SINGLE_POINT = 0x08;

    private const int VERSION = 1;

    /**
     * Select the family expected by the native format.
     *
     * @param SpatialModelEnum $family spatial family to encode
     */
    public function __construct(private SpatialModelEnum $family)
    {
    }

    /**
     * Encode one Geometry or Geography value.
     *
     * @param SpatialInterface $spatial the spatial object to encode
     *
     * @throws UnsupportedSpatialTypeException       when the type or family is unsupported
     * @throws UnsupportedGeometryStructureException when the value cannot be represented
     * @throws UnsupportedDimensionException         when the value has missing or inconsistent ordinates
     */
    public function encode(SpatialInterface $spatial): string
    {
        if ($this->family !== $spatial->getFamily()) {
            throw new UnsupportedSpatialTypeException('The SQL Server encoder strategy must match the spatial family.');
        }

        $srid = $this->srid($spatial);
        $points = new PointArray($spatial);
        $shapes = new ShapeArray($spatial, $points);
        $shapes->append($spatial);

        $optimized = $this->optimizedLayout($spatial->getType(), $points->count());
        $valid = self::SINGLE_POINT === $optimized || 0 === $points->count();
        $dimension = $spatial->getDimension();
        $flags = ($dimension->hasZ() ? self::HAS_Z : 0)
            | ($dimension->hasM() ? self::HAS_M : 0)
            | ($valid ? self::IS_VALID : 0)
            | $optimized;

        $header = pack('VCC', $srid, self::VERSION, $flags);
        if (0 !== $optimized) {
            return $header.$points->encode();
        }

        return $header.pack('V', $points->count()).$points->encode().$shapes->encode();
    }

    /**
     * Select the compact native layout where the root type and count permit it.
     *
     * @param GeometryTypeEnum $type   root geometry type
     * @param int              $points total number of points
     */
    private function optimizedLayout(GeometryTypeEnum $type, int $points): int
    {
        return match (true) {
            GeometryTypeEnum::POINT === $type && 1 === $points => self::SINGLE_POINT,
            GeometryTypeEnum::LINESTRING === $type && 2 === $points => self::SINGLE_LINE_SEGMENT,
            default => 0,
        };
    }

    /**
     * Validate the SRID for the selected SQL Server family.
     *
     * @param SpatialInterface $spatial root spatial object
     *
     * @throws UnsupportedGeometryStructureException when the SRID is outside the profile
     */
    private function srid(SpatialInterface $spatial): int
    {
        $srid = $spatial->getSrid();
        if (SpatialModelEnum::GEOGRAPHY === $this->family) {
            if (!new GeographySrid()->supports($srid)) {
                throw new UnsupportedGeometryStructureException('SQL Server native V1 Geography requires an explicit supported SRID, such as 4326.');
            }

            return $srid;
        }
        if ($srid < 0 || $srid > 999_999) {
            throw new UnsupportedGeometryStructureException('SQL Server Geometry SRIDs must be between 0 and 999999.');
        }

        return $srid;
    }
}
