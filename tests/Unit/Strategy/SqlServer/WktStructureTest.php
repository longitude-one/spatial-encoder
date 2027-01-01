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
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\GeographyCollectionImmutable as GeographyCollection;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\MultiPointImmutable as GeographyMultiPoint;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\PointImmutable as GeographyPoint;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\GeometryCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\LineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\MultiPolygonImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PolygonImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\GeographyCollectionImmutable as MeasuredCollection;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geography\PointImmutable as MeasuredPoint;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Geography\GeographyCollectionImmutable as CollectionZ;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Geography\LineStringImmutable as LineZ;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Geography\MultiLineStringImmutable as MultiLineZ;
use LongitudeOne\SpatialTypes\Types\Dimension3z\Geography\PointImmutable as PointZ;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Geography\GeographyCollectionImmutable as CollectionZM;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Geography\PointImmutable as PointZM;
use PHPUnit\Framework\TestCase;

/**
 * Preserve component boundaries and empty member positions in SQL Server WKT.
 *
 * @internal
 */
final class WktStructureTest extends TestCase
{
    /** No ordinates are available to identify the dimension of an entirely empty value. */
    public function testEmptyValuesRetainTheirHierarchy(): void
    {
        $collection = new CollectionZM(4326, [new PointZM(srid: 4326), new CollectionZM(4326)]);

        self::assertSame('GEOMETRYCOLLECTION (POINT EMPTY, GEOMETRYCOLLECTION EMPTY)', new SqlServerWktEncoderStrategy()->encode($collection));
    }

    /** The only empty Point can be a descendant of a nested collection. */
    public function testGeographyNestedEmptyPoint(): void
    {
        $collection = new MeasuredCollection(4326, [
            new MeasuredPoint(2, 48, 59, 4326),
            new MeasuredCollection(4326, [new MeasuredPoint(srid: 4326)]),
        ]);

        self::assertSame(
            'GEOMETRYCOLLECTION (POINT (2 48 NULL 59), GEOMETRYCOLLECTION (POINT EMPTY))',
            new Encoder(new SqlServerWktEncoderStrategy())->encode($collection)
        );
    }

    /** A nested MultiLineString retains empty strokes and every elevation. */
    public function testMultiLineString(): void
    {
        $collection = new CollectionZ(4326, [
            new MultiLineZ([
                new LineZ([], 4326),
                new LineZ([new PointZ(2, 48, 7, 4326), new PointZ(3, 49, 8, 4326)], 4326),
            ], 4326),
            new PointZ(srid: 4326),
        ]);

        self::assertSame(
            'GEOMETRYCOLLECTION (MULTILINESTRING (EMPTY, (2 48 7, 3 49 8)), POINT EMPTY)',
            new SqlServerWktEncoderStrategy()->encode($collection)
        );
    }

    /** A repeated empty member is a legal sibling at both ends of a MultiPoint. */
    public function testMultiPoint(): void
    {
        $empty = new GeographyPoint(srid: 4326);
        $multiPoint = new GeographyMultiPoint([$empty, new GeographyPoint(2, 48, 4326), $empty], 4326);
        $collection = new GeographyCollection(4326, [$multiPoint, new GeographyMultiPoint([], 4326)]);
        $strategy = new SqlServerWktEncoderStrategy();

        self::assertSame('MULTIPOINT (EMPTY, (2 48), EMPTY)', $strategy->encode($multiPoint));
        self::assertSame('GEOMETRYCOLLECTION (MULTIPOINT (EMPTY, (2 48), EMPTY), MULTIPOINT EMPTY)', $strategy->encode($collection));
    }

    /** Shells, holes, empty polygons and untyped polygon bodies are distinct. */
    public function testMultiPolygon(): void
    {
        $polygon = new PolygonImmutable([
            new LineStringImmutable([
                new PointImmutable(0, 0, 2154),
                new PointImmutable(6, 0, 2154),
                new PointImmutable(0, 6, 2154),
                new PointImmutable(0, 0, 2154),
            ], 2154),
            new LineStringImmutable([
                new PointImmutable(1, 1, 2154),
                new PointImmutable(1, 2, 2154),
                new PointImmutable(2, 1, 2154),
                new PointImmutable(1, 1, 2154),
            ], 2154),
        ], 2154);
        $collection = new GeometryCollectionImmutable(2154, [
            $polygon,
            new PointImmutable(srid: 2154),
            new MultiPolygonImmutable([$polygon, new PolygonImmutable([], 2154)], 2154),
        ]);

        self::assertSame(
            'GEOMETRYCOLLECTION (POLYGON ((0 0, 6 0, 0 6, 0 0), (1 1, 1 2, 2 1, 1 1)), POINT EMPTY, MULTIPOLYGON (((0 0, 6 0, 0 6, 0 0), (1 1, 1 2, 2 1, 1 1)), EMPTY))',
            new SqlServerWktEncoderStrategy()->encode($collection)
        );
    }

    /** Empty and populated XYZM siblings use the same unmarked type name. */
    public function testPopulatedGeographyCollection(): void
    {
        $collection = new CollectionZM(4326, [
            new PointZM(2, 48, 7, 59, 4326),
            new PointZM(srid: 4326),
            new PointZM(3, 49, 8, 60, 4326),
        ]);

        self::assertSame('GEOMETRYCOLLECTION (POINT (2 48 7 59), POINT EMPTY, POINT (3 49 8 60))', new SqlServerWktEncoderStrategy()->encode($collection));
    }
}
