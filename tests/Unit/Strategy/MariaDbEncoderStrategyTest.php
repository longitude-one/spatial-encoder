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

namespace LongitudeOne\SpatialEncoder\Tests\Unit\Strategy;

use LongitudeOne\SpatialEncoder\Encoder;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Strategy\AbstractMySQLMariaDbEncoderStrategy;
use LongitudeOne\SpatialEncoder\Strategy\MariaDbEncoderStrategy;
use LongitudeOne\SpatialEncoder\Strategy\MySQLBinaryStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\GeometryCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\PointImmutable as MeasuredPointImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(AbstractMySQLMariaDbEncoderStrategy::class)]
#[CoversClass(MariaDbEncoderStrategy::class)]
#[CoversClass(MySQLBinaryStrategy::class)]
class MariaDbEncoderStrategyTest extends TestCase
{
    /**
     * MariaDB writes the SRID only once for a nested collection.
     */
    public function testNestedCollection(): void
    {
        $collection = new GeometryCollectionImmutable(4326, [
            new GeometryCollectionImmutable(4326, [new PointImmutable(1, 2, 4326)]),
        ]);
        $encoded = new Encoder(new MariaDbEncoderStrategy())->encode($collection);

        self::assertSame(hex2bin('e61000000107000000010000000107000000010000000101000000000000000000f03f0000000000000040'), $encoded);
        self::assertSame(new MySQLBinaryStrategy()->encode($collection), $encoded);
    }

    /**
     * MariaDB writes SRID 4326 and retains X before Y.
     */
    public function testPointWithSrid4326(): void
    {
        $point = new PointImmutable(1, 2, 4326);
        $encoded = new Encoder(new MariaDbEncoderStrategy())->encode($point);

        self::assertSame(hex2bin('e61000000101000000000000000000f03f0000000000000040'), $encoded);
        self::assertSame(new MySQLBinaryStrategy()->encode($point), $encoded);
    }

    /**
     * MariaDB writes a four-byte prefix even when the SRID is zero.
     */
    public function testPointWithSridZero(): void
    {
        $point = new PointImmutable(1, 2, 0);
        $encoded = new Encoder(new MariaDbEncoderStrategy())->encode($point);

        self::assertSame(hex2bin('000000000101000000000000000000f03f0000000000000040'), $encoded);
        self::assertSame(new MySQLBinaryStrategy()->encode($point), $encoded);
    }

    /**
     * Both strategies reject measured points with the same exception type.
     */
    public function testRejectsMeasuredPointWithMatchingException(): void
    {
        $point = new MeasuredPointImmutable(1, 2, 3, 4326);

        try {
            new MySQLBinaryStrategy()->encode($point);
            self::fail('MySQL accepted an XYM point.');
        } catch (UnsupportedDimensionException $exception) {
            $this->expectException($exception::class);
        }

        new Encoder(new MariaDbEncoderStrategy())->encode($point);
    }
}
