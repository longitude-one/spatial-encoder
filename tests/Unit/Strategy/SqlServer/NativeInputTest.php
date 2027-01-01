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
use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedGeometryStructureException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialEncoder\Strategy\SqlServerGeographyEncoderStrategy;
use LongitudeOne\SpatialEncoder\Strategy\SqlServerGeometryEncoderStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\PointImmutable as GeographyPoint;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\CircularStringImmutable as CircularString;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\GeometryCollectionImmutable as GeometryCollection;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\LineStringImmutable as LineString;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable as GeometryPoint;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PolygonImmutable as Polygon;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Geometry\LineStringImmutable as MeasuredLine;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Geometry\PointImmutable as MeasuredPoint;
use PHPUnit\Framework\TestCase;

/**
 * SQL Server native API, SRID handling and representability checks.
 *
 * @internal
 */
final class NativeInputTest extends TestCase
{
    /** Geography Preserves Supported SRID Other Than 4326. */
    public function testGeographyPreservesSupportedSridOtherThan4326(): void
    {
        self::assertSame('ad100000010c00000000000048400000000000000040', bin2hex(new SqlServerGeographyEncoderStrategy()->encode(new GeographyPoint(2, 48, 4269))));
    }

    /** Geography Rejects Explicit Zero. */
    public function testGeographyRejectsExplicitZero(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeographyEncoderStrategy()->encode(new GeographyPoint(2, 48, 0));
    }

    /** Geography Rejects Omitted SRID. */
    public function testGeographyRejectsOmittedSrid(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeographyEncoderStrategy()->encode(new GeographyPoint(2, 48));
    }

    /** Geography Rejects Out Of Range Latitude. */
    public function testGeographyRejectsOutOfRangeLatitude(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeographyEncoderStrategy()->encode(new GeographyPoint(2, 91, 4326));
    }

    /** Geography Rejects SRID Missing From Server Catalog. */
    public function testGeographyRejectsSridMissingFromServerCatalog(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeographyEncoderStrategy()->encode(new GeographyPoint(2, 48, 4325));
    }

    /** Geography Rejects SRID Outside Protocol Range. */
    public function testGeographyRejectsSridOutsideProtocolRange(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeographyEncoderStrategy()->encode(new GeographyPoint(2, 48, 7844));
    }

    /** Geography Rejects Wrong Family. */
    public function testGeographyRejectsWrongFamily(): void
    {
        $this->expectException(UnsupportedSpatialTypeException::class);

        new SqlServerGeographyEncoderStrategy()->encode(new GeometryPoint(2, 48, 4326));
    }

    /** Geometry Preserves Explicit Zero. */
    public function testGeometryPreservesExplicitZero(): void
    {
        self::assertSame('00000000010c00000000000000400000000000004840', bin2hex(new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(2, 48, 0))));
    }

    /** Geometry Preserves Maximum SRID. */
    public function testGeometryPreservesMaximumSrid(): void
    {
        self::assertSame('3f420f00010c00000000000000400000000000004840', bin2hex(new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(2, 48, 999_999))));
    }

    /** Geometry Preserves Projected SRID. */
    public function testGeometryPreservesProjectedSrid(): void
    {
        self::assertSame('6a080000010c00000000000000400000000000004840', bin2hex(new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(2, 48, 2154))));
    }

    /** Geometry Rejects Negative SRID. */
    public function testGeometryRejectsNegativeSrid(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(2, 48, -1));
    }

    /** Geometry Rejects SRID Above Engine Limit. */
    public function testGeometryRejectsSridAboveEngineLimit(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(2, 48, 1_000_000));
    }

    /** Geometry With Omitted SRID Uses Zero Through Facade. */
    public function testGeometryWithOmittedSridUsesZeroThroughFacade(): void
    {
        $encoder = new Encoder(new SqlServerGeometryEncoderStrategy());

        self::assertSame(hex2bin('00000000010c00000000000000400000000000004840'), $encoder->encode(new GeometryPoint(2, 48)));
    }

    /** Rejects Integer That Cannot Be Represented As Double. */
    public function testRejectsIntegerThatCannotBeRepresentedAsDouble(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(9_007_199_254_740_993, 48, 4326));
    }

    /** Rejects Line String With Only One Point. */
    public function testRejectsLineStringWithOnlyOnePoint(): void
    {
        $spatial = new LineString([new GeometryPoint(2, 48, 4326)], 4326);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeometryEncoderStrategy()->encode($spatial);
    }

    /** Rejects Missing Horizontal Ordinate. */
    public function testRejectsMissingHorizontalOrdinate(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(2, null, 4326));
    }

    /** Rejects Mixed Missing Measure. */
    public function testRejectsMixedMissingMeasure(): void
    {
        $spatial = new MeasuredLine([
            new MeasuredPoint(2, 48, 10, 20, 4326),
            new MeasuredPoint(4, 48, 11, null, 4326),
        ], 4326);
        $this->expectException(UnsupportedDimensionException::class);

        new SqlServerGeometryEncoderStrategy()->encode($spatial);
    }

    /** Rejects Nested Curve. */
    public function testRejectsNestedCurve(): void
    {
        $spatial = new GeometryCollection(4326, [
            new GeometryPoint(2, 48, 4326),
            new CircularString([
                new GeometryPoint(2, 48, 4326),
                new GeometryPoint(4, 50, 4326),
                new GeometryPoint(6, 48, 4326),
            ], 4326),
        ]);
        $this->expectException(UnsupportedSpatialTypeException::class);

        new SqlServerGeometryEncoderStrategy()->encode($spatial);
    }

    /** Rejects Non Finite Ordinate. */
    public function testRejectsNonFiniteOrdinate(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeometryEncoderStrategy()->encode(new GeometryPoint(\INF, 48, 4326));
    }

    /** Rejects Polygon With Open Ring. */
    public function testRejectsPolygonWithOpenRing(): void
    {
        $spatial = new Polygon([
            new LineString([
                new GeometryPoint(2, 48, 4326),
                new GeometryPoint(4, 48, 4326),
                new GeometryPoint(4, 50, 4326),
                new GeometryPoint(2, 50, 4326),
            ], 4326),
        ], 4326);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerGeometryEncoderStrategy()->encode($spatial);
    }
}
