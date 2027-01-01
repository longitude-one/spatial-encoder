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
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\GeographyCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\LineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\MultiLineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\MultiPointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\MultiPolygonImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\PointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\PolygonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Native wire fixtures from SQL Server 2017 Developer 14.0.3530.2.
 * The expected validity flag follows the encoder's conservative policy.
 *
 * @internal
 */
final class GeographyEmptyTest extends TestCase
{
    /** Preserve the type of the empty value without writing any figures or points. */
    public function testGeometryCollectionEmpty(): void
    {
        $spatial = new GeographyCollectionImmutable(4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000104000000000000000001000000FFFFFFFFFFFFFFFF07', strtoupper(bin2hex($encoded)));
    }

    /** Preserve the type of the empty value without writing any figures or points. */
    public function testLineStringEmpty(): void
    {
        $spatial = new LineStringImmutable([], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000104000000000000000001000000FFFFFFFFFFFFFFFF02', strtoupper(bin2hex($encoded)));
    }

    /** Preserve the type of the empty value without writing any figures or points. */
    public function testMultiLineStringEmpty(): void
    {
        $spatial = new MultiLineStringImmutable([], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000104000000000000000001000000FFFFFFFFFFFFFFFF05', strtoupper(bin2hex($encoded)));
    }

    /** Preserve the type of the empty value without writing any figures or points. */
    public function testMultiPointEmpty(): void
    {
        $spatial = new MultiPointImmutable([], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000104000000000000000001000000FFFFFFFFFFFFFFFF04', strtoupper(bin2hex($encoded)));
    }

    /** Preserve the type of the empty value without writing any figures or points. */
    public function testMultiPolygonEmpty(): void
    {
        $spatial = new MultiPolygonImmutable([], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000104000000000000000001000000FFFFFFFFFFFFFFFF06', strtoupper(bin2hex($encoded)));
    }

    /** Preserve the type of the empty value without writing any figures or points. */
    public function testPointEmpty(): void
    {
        $spatial = new PointImmutable(srid: 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000104000000000000000001000000FFFFFFFFFFFFFFFF01', strtoupper(bin2hex($encoded)));
    }

    /** Preserve the type of the empty value without writing any figures or points. */
    public function testPolygonEmpty(): void
    {
        $spatial = new PolygonImmutable([], 4326);
        $encoded = new SqlServerGeographyEncoderStrategy()->encode($spatial);

        self::assertSame('E61000000104000000000000000001000000FFFFFFFFFFFFFFFF03', strtoupper(bin2hex($encoded)));
    }
}
