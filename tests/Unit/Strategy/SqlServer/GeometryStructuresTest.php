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

use LongitudeOne\SpatialEncoder\Strategy\SqlServerGeometryEncoderStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\GeometryCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\LineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PolygonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Native wire fixtures from SQL Server 2017 Developer 14.0.3530.2.
 * The expected validity flag follows the encoder's conservative policy.
 *
 * @internal
 */
final class GeometryStructuresTest extends TestCase
{
    /** Preserve parent indexes and the empty descendant. */
    public function testNestedCollection(): void
    {
        $spatial = new GeometryCollectionImmutable(4326, [
            new PointImmutable(2, 48, 4326),
            new GeometryCollectionImmutable(4326, [
                new LineStringImmutable([
                    new PointImmutable(2, 48, 4326),
                    new PointImmutable(4, 48, 4326),
                    new PointImmutable(4, 50, 4326),
                ], 4326),
                new PointImmutable(srid: 4326),
            ]),
            new PolygonImmutable([
                new LineStringImmutable([
                    new PointImmutable(2, 48, 4326),
                    new PointImmutable(4, 48, 4326),
                    new PointImmutable(4, 50, 4326),
                    new PointImmutable(2, 50, 4326),
                    new PointImmutable(2, 48, 4326),
                ], 4326),
            ], 4326),
        ]);
        $encoded = new SqlServerGeometryEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000100090000000000000000000040000000000000484000000000000000400000000000004840000000000000104000000000000048400000000000001040000000000000494000000000000000400000000000004840000000000000104000000000000048400000000000001040000000000000494000000000000000400000000000004940000000000000004000000000000048400300000001000000000101000000020400000006000000FFFFFFFF000000000700000000000000000100000000010000000702000000010000000202000000FFFFFFFF01000000000200000003', strtoupper(bin2hex($encoded)));
    }

    /** Distinguish the interior figure from the exterior ring. */
    public function testPolygonWithHole(): void
    {
        $spatial = new PolygonImmutable([
            new LineStringImmutable([
                new PointImmutable(2, 48, 4326),
                new PointImmutable(4, 48, 4326),
                new PointImmutable(4, 50, 4326),
                new PointImmutable(2, 50, 4326),
                new PointImmutable(2, 48, 4326),
            ], 4326),
            new LineStringImmutable([
                new PointImmutable(2.5, 48.5, 4326),
                new PointImmutable(2.5, 49, 4326),
                new PointImmutable(3, 49, 4326),
                new PointImmutable(3, 48.5, 4326),
                new PointImmutable(2.5, 48.5, 4326),
            ], 4326),
        ], 4326);
        $encoded = new SqlServerGeometryEncoderStrategy()->encode($spatial);

        self::assertSame('E610000001000A00000000000000000000400000000000004840000000000000104000000000000048400000000000001040000000000000494000000000000000400000000000004940000000000000004000000000000048400000000000000440000000000040484000000000000004400000000000804840000000000000084000000000008048400000000000000840000000000040484000000000000004400000000000404840020000000200000000000500000001000000FFFFFFFF0000000003', strtoupper(bin2hex($encoded)));
    }

    /** Write a compact single-segment payload. */
    public function testTwoPointLineString(): void
    {
        $spatial = new LineStringImmutable([
            new PointImmutable(2, 48, 4326),
            new PointImmutable(4, 48, 4326),
        ], 4326);
        $encoded = new SqlServerGeometryEncoderStrategy()->encode($spatial);

        self::assertSame('E610000001100000000000000040000000000000484000000000000010400000000000004840', strtoupper(bin2hex($encoded)));
    }
}
