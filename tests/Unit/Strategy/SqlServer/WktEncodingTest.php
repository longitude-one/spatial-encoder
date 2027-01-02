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

namespace LongitudeOne\SpatialEncoder\Tests\Unit\Strategy\SqlServer;

use LongitudeOne\SpatialEncoder\Encoder;
use LongitudeOne\SpatialEncoder\Strategy\SqlServerWktEncoderStrategy;
use LongitudeOne\SpatialEncoder\Strategy\WktTextStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\PointImmutable as GeographyPoint;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable as GeometryPoint;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\GeometryCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\LineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\MultiPointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\PointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Geography\PointImmutable as GeographyPointZ;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Geometry\PointImmutable as GeometryPointZ;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Geography\PointImmutable as GeographyPointZM;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Point as MutablePoint;
use PHPUnit\Framework\TestCase;

/**
 * SQL Server constructor text for Geometry and Geography.
 *
 * @internal
 */
final class WktEncodingTest extends TestCase
{
    /** SQL Server needs the measure in the fourth position, even inside a collection. */
    public function testMeasuredCollectionThroughFacade(): void
    {
        $collection = new GeometryCollectionImmutable(4326, [
            new PointImmutable(srid: 4326),
            new PointImmutable(2, 48, 59, 4326),
        ]);
        $encoder = new Encoder(new SqlServerWktEncoderStrategy());

        self::assertSame('GEOMETRYCOLLECTION (POINT EMPTY, POINT (2 48 NULL 59))', $encoder->encode($collection));
        self::assertSame('GEOMETRYCOLLECTION M (POINT M EMPTY, POINT M (2 48 59))', new WktTextStrategy()->encode($collection));
    }

    /** Apply XYM formatting recursively to typed members, anonymous members and vertices. */
    public function testNestedMeasuredCollection(): void
    {
        $collection = new GeometryCollectionImmutable(4326, [
            new PointImmutable(srid: 4326),
            new GeometryCollectionImmutable(4326, [
                new MultiPointImmutable([
                    new PointImmutable(srid: 4326),
                    new PointImmutable(2, 48, 59, 4326),
                ], 4326),
                new LineStringImmutable([
                    new PointImmutable(2, 48, 59, 4326),
                    new PointImmutable(3, 49, 60, 4326),
                ], 4326),
            ]),
        ]);

        self::assertSame(
            'GEOMETRYCOLLECTION (POINT EMPTY, GEOMETRYCOLLECTION (MULTIPOINT (EMPTY, (2 48 NULL 59)), LINESTRING (2 48 NULL 59, 3 49 NULL 60)))',
            new SqlServerWktEncoderStrategy()->encode($collection)
        );
    }

    /** Reuse one strategy across families and dimensions without prefixes or axis changes. */
    public function testPointDimensions(): void
    {
        $strategy = new SqlServerWktEncoderStrategy();

        self::assertSame('POINT (2 48)', $strategy->encode(new GeometryPoint(2, 48, 2154)));
        self::assertSame('POINT (2 48)', $strategy->encode(new GeographyPoint(2, 48, 4326)));
        self::assertSame('POINT (2 48 7)', $strategy->encode(new GeometryPointZ(2, 48, 7, 4326)));
        self::assertSame('POINT (2 48 7)', $strategy->encode(new GeographyPointZ(2, 48, 7, 4326)));
        self::assertSame('POINT (2 48 NULL 59)', $strategy->encode(new PointImmutable(2, 48, 59, 4326)));
        self::assertSame('POINT (2 48 7 59)', $strategy->encode(new GeographyPointZM(2, 48, 7, 59, 4326)));
    }

    /** Formatting retains binary64 precision and the sign of zero before server conversion. */
    public function testPrecisionAndSignedZero(): void
    {
        $point = new MutablePoint(-0.0, 0.10000000000000002, -3.25, 0.0, 4326);
        $strategy = new SqlServerWktEncoderStrategy();

        self::assertSame('POINT (-0 0.10000000000000002 -3.25 0)', $strategy->encode($point));
        $point->setM(-0.0);
        self::assertSame('POINT (-0 0.10000000000000002 -3.25 -0)', $strategy->encode($point));
    }

    /** An application-level precision setting must not round the input. */
    public function testReducedSerializePrecision(): void
    {
        $precision = ini_set('serialize_precision', '3');
        self::assertIsString($precision);

        try {
            $point = new GeometryPoint(0.10000000000000002, -0.0);
            self::assertSame('POINT (0.10000000000000002 -0)', new SqlServerWktEncoderStrategy()->encode($point));
        } finally {
            ini_set('serialize_precision', $precision);
        }
    }
}
