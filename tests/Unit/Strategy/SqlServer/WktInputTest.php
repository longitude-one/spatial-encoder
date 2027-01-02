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

use LongitudeOne\SpatialCore\Enum\CoordinateDimensionEnum;
use LongitudeOne\SpatialCore\Enum\GeometryTypeEnum;
use LongitudeOne\SpatialCore\Enum\SpatialModelEnum;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedGeometryStructureException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialEncoder\Strategy\SqlServerWktEncoderStrategy;
use LongitudeOne\SpatialTypes\Interfaces\CollectionInterface;
use LongitudeOne\SpatialTypes\Interfaces\LineStringInterface;
use LongitudeOne\SpatialTypes\Interfaces\MultiPointInterface;
use LongitudeOne\SpatialTypes\Interfaces\PolygonInterface;
use LongitudeOne\SpatialTypes\Reference\SpatialReference;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\PointImmutable as GeographyPoint;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\CircularStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\GeometryCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\LineStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PolygonImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\PointImmutable as MeasuredPoint;
use LongitudeOne\SpatialTypes\Types\Dimension4zm\Geometry\PointImmutable as PointZM;
use PHPUnit\Framework\TestCase;

/**
 * SQL Server text must reject unrepresentable values before submission.
 *
 * @internal
 */
final class WktInputTest extends TestCase
{
    /** A custom collection can refer to an ancestor. */
    public function testCyclicCollection(): void
    {
        $collection = self::createStub(CollectionInterface::class);
        $collection->method('getDimension')->willReturn(CoordinateDimensionEnum::XY);
        $collection->method('getFamily')->willReturn(SpatialModelEnum::GEOMETRY);
        $collection->method('getSpatialReference')->willReturn(new SpatialReference(4326));
        $collection->method('getType')->willReturn(GeometryTypeEnum::GEOMETRYCOLLECTION);
        $collection->method('getElements')->willReturn([$collection]);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($collection);
    }

    /** Empty points are permitted as members only. */
    public function testEmptyLineVertex(): void
    {
        $line = new LineStringImmutable([new PointImmutable(2, 48, 4326), new PointImmutable(srid: 4326)], 4326);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($line);
    }

    /** An interior vertex cannot be empty even when the ring closes. */
    public function testEmptyRingVertex(): void
    {
        $polygon = new PolygonImmutable([
            new LineStringImmutable([
                new PointImmutable(0, 0, 4326),
                new PointImmutable(srid: 4326),
                new PointImmutable(0, 1, 4326),
                new PointImmutable(0, 0, 4326),
            ], 4326),
        ], 4326);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($polygon);
    }

    /** A MultiPoint cannot silently encode an anonymous LineString body. */
    public function testIncompatibleMultiPointMember(): void
    {
        $multiPoint = self::createStub(MultiPointInterface::class);
        $multiPoint->method('getType')->willReturn(GeometryTypeEnum::MULTIPOINT);
        $multiPoint->method('getPoints')->willReturn([new LineStringImmutable([], 4326)]);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($multiPoint);
    }

    /** A custom Polygon implementation can return a non-linear ring. */
    public function testIncompatibleRing(): void
    {
        $polygon = self::createStub(PolygonInterface::class);
        $polygon->method('getType')->willReturn(GeometryTypeEnum::POLYGON);
        $polygon->method('getRings')->willReturn([new CircularStringImmutable([], 4326)]);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($polygon);
    }

    /** Fail explicitly if a custom LineString implementation supplies a non-point vertex. */
    public function testIncompatibleVertex(): void
    {
        $line = self::createStub(LineStringInterface::class);
        $line->method('getType')->willReturn(GeometryTypeEnum::LINESTRING);
        $line->method('getPoints')->willReturn([new LineStringImmutable([], 4326), new PointImmutable(2, 48, 4326)]);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($line);
    }

    /** The server would round an integer that cannot be represented as a double. */
    public function testLossyInteger(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode(new PointImmutable(9_007_199_254_740_993, 48, 4326));
    }

    /** Partial XY coordinates do not denote an empty point. */
    public function testMissingHorizontalOrdinate(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode(new PointImmutable(2, null, 4326));
    }

    /** A declared measure is required even if X and Y are present. */
    public function testMissingMeasure(): void
    {
        $this->expectException(UnsupportedDimensionException::class);

        new SqlServerWktEncoderStrategy()->encode(new MeasuredPoint(2, 48, null, 4326));
    }

    /** The NULL placeholder is reserved for XYM. */
    public function testMissingZ(): void
    {
        $this->expectException(UnsupportedDimensionException::class);

        new SqlServerWktEncoderStrategy()->encode(new PointZM(2, 48, null, 59, 4326));
    }

    /** An empty member still has a declared dimension. */
    public function testMixedDimensions(): void
    {
        $value = new GeometryCollectionImmutable(4326, [new PointImmutable(2, 48, 4326), new MeasuredPoint(srid: 4326)]);
        $this->expectException(UnsupportedDimensionException::class);

        new SqlServerWktEncoderStrategy()->encode($value);
    }

    /** Members must belong to the same spatial family. */
    public function testMixedFamilies(): void
    {
        $value = new GeometryCollectionImmutable(4326, [new GeographyPoint(srid: 4326)]);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($value);
    }

    /** The constructor accepts a single spatial reference for the entire value. */
    public function testMixedReferences(): void
    {
        $value = new GeometryCollectionImmutable(4326, [new PointImmutable(2, 48, 2154)]);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($value);
    }

    /** Reject unsupported nested types even when empty. */
    public function testNestedCurve(): void
    {
        $value = new GeometryCollectionImmutable(4326, [new PointImmutable(srid: 4326), new CircularStringImmutable([], 4326)]);
        $this->expectException(UnsupportedSpatialTypeException::class);

        new SqlServerWktEncoderStrategy()->encode($value);
    }

    /** A measure must be finite. */
    public function testNonFiniteMeasure(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode(new MeasuredPoint(2, 48, \NAN, 4326));
    }

    /** A LineString must be empty or have at least two vertices. */
    public function testOnePointLine(): void
    {
        $line = new LineStringImmutable([new PointImmutable(2, 48, 4326)], 4326);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($line);
    }

    /** Open rings cannot be repaired during encoding. */
    public function testOpenRing(): void
    {
        $value = new PolygonImmutable([
            new LineStringImmutable([
                new PointImmutable(0, 0, 4326),
                new PointImmutable(1, 0, 4326),
                new PointImmutable(1, 1, 4326),
                new PointImmutable(0, 1, 4326),
            ], 4326),
        ], 4326);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($value);
    }

    /** A Geography position outside the latitude range is unrepresentable. */
    public function testOutOfRangeLatitude(): void
    {
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode(new GeographyPoint(2, 91, 4326));
    }

    /** An empty Polygon and a Polygon containing an empty ring are distinct. */
    public function testShortRing(): void
    {
        $value = new PolygonImmutable([new LineStringImmutable([], 4326)], 4326);
        $this->expectException(UnsupportedGeometryStructureException::class);

        new SqlServerWktEncoderStrategy()->encode($value);
    }
}
