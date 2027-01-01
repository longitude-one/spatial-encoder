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

use LongitudeOne\SpatialEncoder\Strategy\SqlServerGeographyEncoderStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\GeographyCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\LineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\MultiLineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\MultiPointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\MultiPolygonImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\PointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\PolygonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Native wire fixtures from SQL Server 2017 Developer 14.0.3530.2.
 * The expected validity flag follows the encoder's conservative policy.
 *
 * @internal
 */
final class GeographyXYMTest extends TestCase
{
    /** Preserve types, figure offsets and member order. */
    public function testGeometryCollection(): void
    {
        $spatial = new GeographyCollectionImmutable(4326, [
            new PointImmutable(2, 48, 20, 4326),
            new LineStringImmutable([
                new PointImmutable(2, 48, 20, 4326),
                new PointImmutable(4, 48, 21, 4326),
                new PointImmutable(4, 50, 22, 4326),
            ], 4326),
        ]);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E6100000010204000000000000000000484000000000000000400000000000004840000000000000004000000000000048400000000000001040000000000000494000000000000010400000000000003440000000000000344000000000000035400000000000003640020000000100000000010100000003000000FFFFFFFF0000000007000000000000000001000000000100000002', strtoupper(bin2hex($encoded)));
    }

    /** Write a stroke in the general native layout. */
    public function testLineString(): void
    {
        $spatial = new LineStringImmutable([
            new PointImmutable(2, 48, 20, 4326),
            new PointImmutable(4, 48, 21, 4326),
            new PointImmutable(4, 50, 22, 4326),
        ], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E610000001020300000000000000000048400000000000000040000000000000484000000000000010400000000000004940000000000000104000000000000034400000000000003540000000000000364001000000010000000001000000FFFFFFFF0000000002', strtoupper(bin2hex($encoded)));
    }

    /** Write the shared line figures with ordered child shapes. */
    public function testMultiLineString(): void
    {
        $spatial = new MultiLineStringImmutable([
            new LineStringImmutable([
                new PointImmutable(2, 48, 20, 4326),
                new PointImmutable(4, 48, 21, 4326),
            ], 4326),
            new LineStringImmutable([
                new PointImmutable(4, 50, 22, 4326),
                new PointImmutable(2, 50, 23, 4326),
            ], 4326),
        ], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E6100000010204000000000000000000484000000000000000400000000000004840000000000000104000000000000049400000000000001040000000000000494000000000000000400000000000003440000000000000354000000000000036400000000000003740020000000100000000010200000003000000FFFFFFFF0000000005000000000000000002000000000100000002', strtoupper(bin2hex($encoded)));
    }

    /** Write each point as a stroke with its own child shape. */
    public function testMultiPoint(): void
    {
        $spatial = new MultiPointImmutable([
            new PointImmutable(2, 48, 20, 4326),
            new PointImmutable(4, 48, 21, 4326),
        ], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E6100000010202000000000000000000484000000000000000400000000000004840000000000000104000000000000034400000000000003540020000000100000000010100000003000000FFFFFFFF0000000004000000000000000001000000000100000001', strtoupper(bin2hex($encoded)));
    }

    /** Write polygon figures under the multi-polygon root. */
    public function testMultiPolygon(): void
    {
        $spatial = new MultiPolygonImmutable([
            new PolygonImmutable([
                new LineStringImmutable([
                    new PointImmutable(2, 48, 20, 4326),
                    new PointImmutable(4, 48, 21, 4326),
                    new PointImmutable(4, 50, 22, 4326),
                    new PointImmutable(2, 50, 23, 4326),
                    new PointImmutable(2, 48, 20, 4326),
                ], 4326),
            ], 4326),
        ], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E610000001020500000000000000000048400000000000000040000000000000484000000000000010400000000000004940000000000000104000000000000049400000000000000040000000000000484000000000000000400000000000003440000000000000354000000000000036400000000000003740000000000000344001000000020000000002000000FFFFFFFF0000000006000000000000000003', strtoupper(bin2hex($encoded)));
    }

    /** Write a compact single-point payload. */
    public function testPoint(): void
    {
        $spatial = new PointImmutable(2, 48, 20, 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E6100000010E000000000000484000000000000000400000000000003440', strtoupper(bin2hex($encoded)));
    }

    /** Write the exterior ring and its point offset. */
    public function testPolygon(): void
    {
        $spatial = new PolygonImmutable([
            new LineStringImmutable([
                new PointImmutable(2, 48, 20, 4326),
                new PointImmutable(4, 48, 21, 4326),
                new PointImmutable(4, 50, 22, 4326),
                new PointImmutable(2, 50, 23, 4326),
                new PointImmutable(2, 48, 20, 4326),
            ], 4326),
        ], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E610000001020500000000000000000048400000000000000040000000000000484000000000000010400000000000004940000000000000104000000000000049400000000000000040000000000000484000000000000000400000000000003440000000000000354000000000000036400000000000003740000000000000344001000000020000000001000000FFFFFFFF0000000003', strtoupper(bin2hex($encoded)));
    }
}
