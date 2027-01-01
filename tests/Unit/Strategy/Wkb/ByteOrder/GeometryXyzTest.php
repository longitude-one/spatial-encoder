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

namespace LongitudeOne\SpatialEncoder\Tests\Unit\Strategy\Wkb\ByteOrder;

use LongitudeOne\SpatialCore\Enum\ByteOrderEnum;
use LongitudeOne\SpatialEncoder\Strategy\Wkb\WkbTypeEncoder;
use LongitudeOne\SpatialEncoder\Strategy\WkbBinaryStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension3z\LineString;
use LongitudeOne\SpatialTypes\Types\Dimension3z\MultiLineString;
use LongitudeOne\SpatialTypes\Types\Dimension3z\MultiPoint;
use LongitudeOne\SpatialTypes\Types\Dimension3z\MultiPolygon;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Point;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Polygon;
use LongitudeOne\SpatialTypes\Types\Dimension3z\PolyhedralSurface;
use LongitudeOne\SpatialTypes\Types\Dimension3z\SpatialCollection;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Triangle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Literal fixtures for both ISO WKB byte orders for Geometry objects with elevation (XYZ).
 *
 * @internal
 */
#[CoversClass(WkbBinaryStrategy::class)]
#[CoversClass(WkbTypeEncoder::class)]
class GeometryXyzTest extends TestCase
{
    /** Write a collection containing a point and a line. */
    public function testGeometryCollection(): void
    {
        $collection = new SpatialCollection([
            new Point(1, 2, 5, 4326),
            new LineString([[0, 0, 6], [2, 3, 7]], 4326),
        ], 4326);

        // Reference geometry in WKT: GEOMETRYCOLLECTION Z (POINT Z (1 2 5), LINESTRING Z (0 0 6, 2 3 7))
        self::assertSame(
            '00000003ef0000000200000003e93ff00000000000004000000000000000401400000000000000000003ea0000000200000000000000000000000000000000401800000000000040000000000000004008000000000000401c000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($collection))
        );
        self::assertSame(
            '01ef0300000200000001e9030000000000000000f03f0000000000000040000000000000144001ea03000002000000000000000000000000000000000000000000000000001840000000000000004000000000000008400000000000001c40',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($collection))
        );
    }

    /** Preserve the type and dimension of an empty GeometryCollection. */
    public function testGeometryCollectionEmpty(): void
    {
        $collection = new SpatialCollection([], 4326);

        // Reference geometry in WKT: GEOMETRYCOLLECTION Z EMPTY
        self::assertSame(
            '00000003ef00000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($collection))
        );
        self::assertSame(
            '01ef03000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($collection))
        );
    }

    /** Write three points in their original order. */
    public function testLineString(): void
    {
        $line = new LineString([[0, 0, 5], [2, 3, 6], [4, 1, 7]], 4326);

        // Reference geometry in WKT: LINESTRING Z (0 0 5, 2 3 6, 4 1 7)
        self::assertSame(
            '00000003ea0000000300000000000000000000000000000000401400000000000040000000000000004008000000000000401800000000000040100000000000003ff0000000000000401c000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($line))
        );
        self::assertSame(
            '01ea030000030000000000000000000000000000000000000000000000000014400000000000000040000000000000084000000000000018400000000000001040000000000000f03f0000000000001c40',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($line))
        );
    }

    /** Preserve the type and dimension of an empty LineString. */
    public function testLineStringEmpty(): void
    {
        $line = new LineString([], 4326);

        // Reference geometry in WKT: LINESTRING Z EMPTY
        self::assertSame(
            '00000003ea00000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($line))
        );
        self::assertSame(
            '01ea03000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($line))
        );
    }

    /** Write two lines in their original order. */
    public function testMultiLineString(): void
    {
        $lines = new MultiLineString([
            [[0, 0, 5], [2, 3, 6]],
            [[4, 1, 7], [5, 2, 8]],
        ], 4326);

        // Reference geometry in WKT: MULTILINESTRING Z ((0 0 5, 2 3 6), (4 1 7, 5 2 8))
        self::assertSame(
            '00000003ed0000000200000003ea0000000200000000000000000000000000000000401400000000000040000000000000004008000000000000401800000000000000000003ea0000000240100000000000003ff0000000000000401c000000000000401400000000000040000000000000004020000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($lines))
        );
        self::assertSame(
            '01ed0300000200000001ea0300000200000000000000000000000000000000000000000000000000144000000000000000400000000000000840000000000000184001ea030000020000000000000000001040000000000000f03f0000000000001c40000000000000144000000000000000400000000000002040',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($lines))
        );
    }

    /** Preserve the type and dimension of an empty MultiLineString. */
    public function testMultiLineStringEmpty(): void
    {
        $lines = new MultiLineString([], 4326);

        // Reference geometry in WKT: MULTILINESTRING Z EMPTY
        self::assertSame(
            '00000003ed00000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($lines))
        );
        self::assertSame(
            '01ed03000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($lines))
        );
    }

    /** Write two distinct points with their own WKB headers. */
    public function testMultiPoint(): void
    {
        $points = new MultiPoint([[1, 2, 5], [3, 4, 6]], 4326);

        // Reference geometry in WKT: MULTIPOINT Z ((1 2 5), (3 4 6))
        self::assertSame(
            '00000003ec0000000200000003e93ff00000000000004000000000000000401400000000000000000003e9400800000000000040100000000000004018000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($points))
        );
        self::assertSame(
            '01ec0300000200000001e9030000000000000000f03f0000000000000040000000000000144001e9030000000000000000084000000000000010400000000000001840',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($points))
        );
    }

    /** Preserve the type and dimension of an empty MultiPoint. */
    public function testMultiPointEmpty(): void
    {
        $points = new MultiPoint([], 4326);

        // Reference geometry in WKT: MULTIPOINT Z EMPTY
        self::assertSame(
            '00000003ec00000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($points))
        );
        self::assertSame(
            '01ec03000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($points))
        );
    }

    /** Write two polygons with their own closed exterior rings. */
    public function testMultiPolygon(): void
    {
        $polygons = new MultiPolygon([
            [[[0, 0, 5], [2, 0, 5], [0, 2, 5], [0, 0, 5]]],
            [[[3, 3, 6], [5, 3, 6], [3, 5, 6], [3, 3, 6]]],
        ], 4326);

        // Reference geometry in WKT: MULTIPOLYGON Z (((0 0 5, 2 0 5, 0 2 5, 0 0 5)), ((3 3 6, 5 3 6, 3 5 6, 3 3 6)))
        self::assertSame(
            '00000003ee0000000200000003eb000000010000000400000000000000000000000000000000401400000000000040000000000000000000000000000000401400000000000000000000000000004000000000000000401400000000000000000000000000000000000000000000401400000000000000000003eb0000000100000004400800000000000040080000000000004018000000000000401400000000000040080000000000004018000000000000400800000000000040140000000000004018000000000000400800000000000040080000000000004018000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($polygons))
        );
        self::assertSame(
            '01ee0300000200000001eb030000010000000400000000000000000000000000000000000000000000000000144000000000000000400000000000000000000000000000144000000000000000000000000000000040000000000000144000000000000000000000000000000000000000000000144001eb0300000100000004000000000000000000084000000000000008400000000000001840000000000000144000000000000008400000000000001840000000000000084000000000000014400000000000001840000000000000084000000000000008400000000000001840',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($polygons))
        );
    }

    /** Preserve the type and dimension of an empty MultiPolygon. */
    public function testMultiPolygonEmpty(): void
    {
        $polygons = new MultiPolygon([], 4326);

        // Reference geometry in WKT: MULTIPOLYGON Z EMPTY
        self::assertSame(
            '00000003ee00000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($polygons))
        );
        self::assertSame(
            '01ee03000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($polygons))
        );
    }

    /** Write a point with fractional and negative ordinates. */
    public function testPoint(): void
    {
        $point = new Point(2.5, -3, 5, 4326);

        // Reference geometry in WKT: POINT Z (2.5 -3 5)
        self::assertSame(
            '00000003e94004000000000000c0080000000000004014000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($point))
        );
        self::assertSame(
            '01e9030000000000000000044000000000000008c00000000000001440',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($point))
        );
    }

    /** Preserve the type and dimension of an empty Point. */
    public function testPointEmpty(): void
    {
        $point = new Point(srid: 4326);

        // Reference geometry in WKT: POINT Z EMPTY
        self::assertSame(
            '00000003e97ff80000000000007ff80000000000007ff8000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($point))
        );
        self::assertSame(
            '01e9030000000000000000f87f000000000000f87f000000000000f87f',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($point))
        );
    }

    /** Write an exterior ring followed by an interior hole. */
    public function testPolygon(): void
    {
        $polygon = new Polygon([
            [[0, 0, 5], [4, 0, 5], [4, 4, 5], [0, 4, 5], [0, 0, 5]],
            [[1, 1, 5], [1, 2, 5], [2, 2, 5], [2, 1, 5], [1, 1, 5]],
        ], 4326);

        // Reference geometry in WKT: POLYGON Z ((0 0 5, 4 0 5, 4 4 5, 0 4 5, 0 0 5), (1 1 5, 1 2 5, 2 2 5, 2 1 5, 1 1 5))
        self::assertSame(
            '00000003eb0000000200000005000000000000000000000000000000004014000000000000401000000000000000000000000000004014000000000000401000000000000040100000000000004014000000000000000000000000000040100000000000004014000000000000000000000000000000000000000000004014000000000000000000053ff00000000000003ff000000000000040140000000000003ff00000000000004000000000000000401400000000000040000000000000004000000000000000401400000000000040000000000000003ff000000000000040140000000000003ff00000000000003ff00000000000004014000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($polygon))
        );
        self::assertSame(
            '01eb030000020000000500000000000000000000000000000000000000000000000000144000000000000010400000000000000000000000000000144000000000000010400000000000001040000000000000144000000000000000000000000000001040000000000000144000000000000000000000000000000000000000000000144005000000000000000000f03f000000000000f03f0000000000001440000000000000f03f000000000000004000000000000014400000000000000040000000000000004000000000000014400000000000000040000000000000f03f0000000000001440000000000000f03f000000000000f03f0000000000001440',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($polygon))
        );
    }

    /** Preserve the type and dimension of an empty Polygon. */
    public function testPolygonEmpty(): void
    {
        $polygon = new Polygon([], 4326);

        // Reference geometry in WKT: POLYGON Z EMPTY
        self::assertSame(
            '00000003eb00000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($polygon))
        );
        self::assertSame(
            '01eb03000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($polygon))
        );
    }

    /** Write two adjacent polygon patches sharing an edge. */
    public function testPolyhedralSurface(): void
    {
        $surface = new PolyhedralSurface([
            [[[0, 0, 5], [1, 0, 5], [1, 1, 5], [0, 1, 5], [0, 0, 5]]],
            [[[1, 0, 5], [2, 0, 5], [2, 1, 5], [1, 1, 5], [1, 0, 5]]],
        ], 4326);

        // Reference geometry in WKT: POLYHEDRALSURFACE Z (((0 0 5, 1 0 5, 1 1 5, 0 1 5, 0 0 5)), ((1 0 5, 2 0 5, 2 1 5, 1 1 5, 1 0 5)))
        self::assertSame(
            '00000003f70000000200000003eb00000001000000050000000000000000000000000000000040140000000000003ff0000000000000000000000000000040140000000000003ff00000000000003ff0000000000000401400000000000000000000000000003ff0000000000000401400000000000000000000000000000000000000000000401400000000000000000003eb00000001000000053ff00000000000000000000000000000401400000000000040000000000000000000000000000000401400000000000040000000000000003ff000000000000040140000000000003ff00000000000003ff000000000000040140000000000003ff000000000000000000000000000004014000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($surface))
        );
        self::assertSame(
            '01f70300000200000001eb0300000100000005000000000000000000000000000000000000000000000000001440000000000000f03f00000000000000000000000000001440000000000000f03f000000000000f03f00000000000014400000000000000000000000000000f03f000000000000144000000000000000000000000000000000000000000000144001eb0300000100000005000000000000000000f03f000000000000000000000000000014400000000000000040000000000000000000000000000014400000000000000040000000000000f03f0000000000001440000000000000f03f000000000000f03f0000000000001440000000000000f03f00000000000000000000000000001440',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($surface))
        );
    }

    /** Preserve the type and dimension of an empty PolyhedralSurface. */
    public function testPolyhedralSurfaceEmpty(): void
    {
        $surface = new PolyhedralSurface([], 4326);

        // Reference geometry in WKT: POLYHEDRALSURFACE Z EMPTY
        self::assertSame(
            '00000003f700000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($surface))
        );
        self::assertSame(
            '01f703000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($surface))
        );
    }

    /** Write three vertices and the closing position. */
    public function testTriangle(): void
    {
        $triangle = new Triangle([[[0, 0, 5], [2, 0, 5], [0, 2, 5], [0, 0, 5]]], 4326);

        // Reference geometry in WKT: TRIANGLE Z ((0 0 5, 2 0 5, 0 2 5, 0 0 5))
        self::assertSame(
            '00000003f90000000100000004000000000000000000000000000000004014000000000000400000000000000000000000000000004014000000000000000000000000000040000000000000004014000000000000000000000000000000000000000000004014000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($triangle))
        );
        self::assertSame(
            '01f90300000100000004000000000000000000000000000000000000000000000000001440000000000000004000000000000000000000000000001440000000000000000000000000000000400000000000001440000000000000000000000000000000000000000000001440',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($triangle))
        );
    }

    /** Preserve the type and dimension of an empty Triangle. */
    public function testTriangleEmpty(): void
    {
        $triangle = new Triangle([], 4326);

        // Reference geometry in WKT: TRIANGLE Z EMPTY
        self::assertSame(
            '00000003f900000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::BIG_ENDIAN])->encode($triangle))
        );
        self::assertSame(
            '01f903000000000000',
            bin2hex(new WkbBinaryStrategy(['byte_order' => ByteOrderEnum::LITTLE_ENDIAN])->encode($triangle))
        );
    }
}
