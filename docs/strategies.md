# Serialization strategies

Choose a strategy for the format expected by your consumer.
The encoder accepts mutable and immutable spatial objects without modifying them.

`longitude-one/spatial-core` 2.0.1 or newer within the 2.x series supplies shared
geometry base codes and SQL/MM WKB dimension offsets. Each strategy keeps its
own supported-type list: a shared code does not add encoding support. EWKB
retains its dimension flags. MySQL and MariaDB internal binary support only XY.

## Choose a format

| Strategy | Output | Dimensions | SRID included |
| --- | --- | --- | --- |
| `WktTextStrategy` | Readable WKT text | XY, XYZ, XYM, XYZM | No |
| `EwktTextStrategy` | WKT with a spatial reference | XY, XYZ, XYM, XYZM | When nonzero |
| `WkbBinaryStrategy` | ISO WKB bytes | XY, XYZ, XYM, XYZM | No |
| `EwkbBinaryStrategy` | PostGIS EWKB bytes | XY, XYZ, XYM, XYZM | When nonzero |
| `MySQLBinaryStrategy` | MySQL internal bytes | XY | Always, as a prefix |
| `MariaDbEncoderStrategy` | MariaDB internal bytes | XY | Always, as a prefix |
| `SqlServerWktEncoderStrategy` | SQL Server Geometry or Geography constructor text | XY, XYZ, XYM, XYZM | No |
| `SqlServerGeometryEncoderStrategy` | SQL Server native Geometry V1 bytes | XY, XYZ, XYM, XYZM | Always, as a prefix |
| `SqlServerGeographyEncoderStrategy` | SQL Server native Geography V1 bytes | XY, XYZ, XYM, XYZM | Always, as a prefix |
| `GeoJsonStrategy` | GeoJSON geometry text | XY, XYZ | No |

All strategies support Point, LineString, Polygon, their multi-geometries,
and geometry collections. Standard WKT, EWKT, WKB, and EWKB also support Triangle
and PolyhedralSurface; polyhedral surfaces are available in XYZ and XYZM.
Standard WKT, EWKT, WKB, and EWKB also support CircularString and CompoundCurve
in all four dimensions.
Other curved geometry types and TIN remain unsupported.

## Encode an object

```php
require 'vendor/autoload.php';

use LongitudeOne\SpatialEncoder\Encoder;
use LongitudeOne\SpatialEncoder\Strategy\WktTextStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable;

$point = new PointImmutable(1, 2, 4326);
$encoder = new Encoder(new WktTextStrategy());

echo $encoder->encode($point);
// POINT (1 2)
```

Replace the strategy to change the output format. Strategies can also be
called directly with `$strategy->encode($point)`.
Binary strategies return raw bytes; use `bin2hex()` only to display them.

### Encode a geometry for MariaDB

Pass `MariaDbEncoderStrategy` to `Encoder` to produce MariaDB internal geometry
bytes. The first four bytes store the little-endian SRID (zero if absent),
followed by little-endian WKB. The SRID belongs to the internal format.
Standard WKB starts with the byte-order marker. See
[OGC Simple Feature Access 1.2.1, § 8](https://docs.ogc.org/is/06-103r4/06-103r4.pdf).

```php
use LongitudeOne\SpatialEncoder\Encoder;
use LongitudeOne\SpatialEncoder\Strategy\MariaDbEncoderStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\PointImmutable;

$encoder = new Encoder(new MariaDbEncoderStrategy());
$binary = $encoder->encode(new PointImmutable(1, 2, 4326));

echo bin2hex($binary);
// e61000000101000000000000000000f03f0000000000000040
```

`MariaDbEncoderStrategy` and `MySQLBinaryStrategy` produce identical bytes and
apply the same limits and exceptions.

### Encode a spatial object for SQL Server

The application or Doctrine mapping chooses one representation for the entire
value. Check for an entirely empty value first. A collection may contain members
and still have no coordinate positions.

| First matching condition | Strategy | SQL Server operation |
| --- | --- | --- |
| No positions anywhere, including all-empty collections | Native Geometry or Geography V1 | `CAST` |
| A populated collection contains an empty Point at any depth, including in a MultiPoint | `SqlServerWktEncoderStrategy` | `STGeomFromText` |
| Any other populated value | `WkbBinaryStrategy` | `STGeomFromWKB` |

Handle SQL `NULL` separately. The caller supplies the SRID to both constructors
and checks SQL Server validity and native V1 eligibility independently.
The encoder does not select a format, bind parameters or certify topology.

#### SQL Server constructor text

SQL Server rejects the NaN ordinates used by WKB for an empty Point.
Use `SqlServerWktEncoderStrategy::encode(SpatialInterface $spatial): string`
to preserve that member and the positions of its siblings. The same strategy
writes X before Y for both [Geometry](https://learn.microsoft.com/en-us/sql/t-sql/spatial-geometry/stgeomfromtext-geometry-data-type?view=sql-server-ver17)
and [Geography](https://learn.microsoft.com/en-us/sql/t-sql/spatial-geography/stgeomfromtext-geography-data-type?view=sql-server-ver17).

```php
require 'vendor/autoload.php';

use LongitudeOne\SpatialEncoder\Encoder;
use LongitudeOne\SpatialEncoder\Strategy\SqlServerWktEncoderStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\GeometryCollectionImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\PointImmutable;

$collection = new GeometryCollectionImmutable(4326, [
    new PointImmutable(srid: 4326),
    new PointImmutable(2, 48, 59, 4326),
]);

$encoder = new Encoder(new SqlServerWktEncoderStrategy());
echo $encoder->encode($collection);
// GEOMETRYCOLLECTION (POINT EMPTY, POINT (2 48 NULL 59))
```

The result contains only the text argument. Pass `$collection->getSrid()`
separately. This SQL Server dialect omits the ISO WKT dimension markers
at every nesting level. Compare ISO/IEC CD 13249-3:201x(E), § 5.1.57
(Committee Draft, 2009-01-16). Existing WKT, EWKT, WKB, EWKB and native
strategies keep their original formats.

| Dimension | SQL Server text |
| --- | --- |
| XY | `POINT (2 48)` |
| XYZ | `POINT (2 48 7)` |
| XYM | `POINT (2 48 NULL 59)` |
| XYZM | `POINT (2 48 7 59)` |

For XYM, `NULL` reserves the elevation slot so SQL Server reads the fourth
ordinate as a measure. A MultiPoint uses untyped member bodies, for example
`MULTIPOINT (EMPTY, (2 48), EMPTY)`. A value with no coordinates has no
textual indication of Z or M, so use native dimension flags to persist it.
The encoder retains negative zero. SQL Server may convert `-0.0` to `+0.0`
when parsing WKT. This is the only permitted loss of precision.

This dialect supports the seven types in the native profile. Unsupported
types raise `UnsupportedSpatialTypeException`. Mixed dimensions and missing
declared Z or M raise `UnsupportedDimensionException`. Incompatible family
or spatial reference, malformed structures, empty line or ring vertices
and coordinates that cannot fit in a finite double raise
`UnsupportedGeometryStructureException`.

#### Native SQL Server V1

Use `SqlServerGeometryEncoderStrategy` for a `geometry` column and
`SqlServerGeographyEncoderStrategy` for a `geography` column. Each strategy
requires the spatial object to belong to the corresponding family.

```php
require 'vendor/autoload.php';

use LongitudeOne\SpatialEncoder\Encoder;
use LongitudeOne\SpatialEncoder\Strategy\SqlServerGeographyEncoderStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geography\PointImmutable;

$point = new PointImmutable(2, 48, 4326);
$encoder = new Encoder(new SqlServerGeographyEncoderStrategy());
$binary = $encoder->encode($point);

echo bin2hex($binary);
// e6100000010c00000000000048400000000000000040
```

Pass the raw bytes to SQL Server as binary data. SQL Server exposes the native
format through `Serialize()` and `Deserialize()`. Use `bin2hex()` for display.
`STAsBinary()` returns WKB, which is a separate format.

Before encoding, the caller must reliably establish that the whole spatial value,
including every nested member, fits the supported SQL Server native V1 profile.
The encoder runs entirely in PHP and checks native structure and representability.

The native version 1 profile supports Point, LineString, Polygon and their
multi-geometries, plus geometry collections. It preserves member order,
nesting, polygon holes, and typed EMPTY values representable by Spatial Types.
A native value has one dimension (XY, XYZ, XYM or XYZM) and one SRID throughout.
Coordinates remain X/Y in PHP. Geography writes latitude before longitude on
the wire and performs no reprojection or coordinate normalization. Both formats
write little-endian coordinates and SRID, separate arrays for Z and M, and
compact payloads for a single point or a two-point line.

The Geometry strategy preserves SRIDs from 0 through 999999, inclusive, using
zero if the object was constructed without an SRID. Supply an explicit SRID
for Geography, such as 4326. Spatial Types exposes both omitted and explicit
zero as the same integer. Geography rejects zero in both cases. Supported
Geography SRIDs are the SQL Server 2017 entries in
`sys.spatial_reference_systems` within the MS-SSCLRT range 4120–4999.

The encoder sets `IsValid` for structurally validated non-empty points and empty
values. It leaves the bit at zero for polygons and other values of unknown validity.

For `GEOGRAPHY` V1, MS-SSCLRT specifies that the validity bit `V` (`0x04`) is
always set. The encoder deliberately deviates from that requirement by leaving
the bit clear when validity is unknown.
[MS-SSCLRT revision 9.0, § 2.1.1, p. 10](https://sqlprotocoldoc.z19.web.core.windows.net/MS-SSCLRT/%5BMS-SSCLRT%5D.pdf#page=10)

For example, SQL Server 2017 deserializes the V1 bytes for the valid Geography
polygon `POLYGON((2 48, 4 48, 4 50, 2 50, 2 48))` with SRID 4326 and
`IsValid = 0`. `AsTextZM()` recovers the coordinates, `STIsValid()` returns zero,
and `STArea()` fails. The current Spatial Decoder rejects the native bytes with
the bit cleared. See [methods available on invalid geography instances](https://learn.microsoft.com/en-us/sql/t-sql/spatial-geography/makevalid-geography-data-type?view=sql-server-ver17).

Curves and geometry types outside the seven supported types fail with
`UnsupportedSpatialTypeException`, as does a mismatched family. Mixed coordinate
dimensions or absent Z/M within a declared dimension raise
`UnsupportedDimensionException`. Invalid SRIDs, coordinates that cannot be
represented, and malformed primitive structures raise
`UnsupportedGeometryStructureException`.

For Geography, check that the interior selected by SQL Server's ring orientation
conventions fits within one hemisphere. Reversing the example ring to
`POLYGON((2 48, 2 50, 4 50, 4 48, 2 48))` selects an interior larger than a hemisphere.
SQL Server 2017 serializes this reversed polygon as V2. If the caller passes it
through, the PHP encoder emits V1 bytes without signalling that the polygon
falls outside the V1 profile.

SQL Server 2017 also emitted V2 for a self-intersecting ring. Version 2 and
FullGlobe are outside this encoder's wire profile.

See [MS-SSCLRT revision 9.0, §§ 2.1.1–2.1.7](https://learn.microsoft.com/en-us/openspecs/sql_server_protocols/ms-ssclrt/77460aa9-8c2f-4449-a65e-1d649ebd77fa).

## Before encoding

Validate your geometry first: encoding is not a general geometry validator.
See [Validate Before Encoding](validation.md).

An SRID does not transform coordinates. Native SQL Server Geography is the only strategy
that writes latitude before longitude. All strategies preserve public X/Y coordinates
without reprojection or unit conversion.

## Format limits

- **WKT / EWKT:** EWKT adds one outer `SRID=...;` prefix when the SRID is nonzero.
- **WKB / EWKB:** the enum-only `byte_order` option defaults to
  `ByteOrderEnum::LITTLE_ENDIAN`; use `ByteOrderEnum::BIG_ENDIAN` for big-endian output. See [Strategy configuration](strategy-configuration.md#wkb-and-ewkb-byte-order).
  WKB uses ISO dimension offsets;
  EWKB uses dimension flags and writes a nonzero SRID only on the outer geometry.
- **MySQL and MariaDB:** output includes a four-byte little-endian SRID prefix.
  Supply X/longitude before Y/latitude. Only XY is accepted; empty values are
  limited to geometry collections, including nested members.
- **GeoJSON:** supply WGS 84 longitude/latitude coordinates, with height in metres
  for XYZ. Reference metadata is omitted without checking the supplied SRID.
  Measured coordinates, Triangle, and PolyhedralSurface are rejected.

### MySQL and MariaDB geometry types

The shared allow-list contains only Point, LineString, Polygon,
GeometryCollection, MultiPoint, MultiLineString, and MultiPolygon, matching the
[native MySQL geometry model](https://dev.mysql.com/doc/refman/8.4/en/spatial-type-overview.html).
This is a vendor capability boundary, not a restriction on ISO spatial types.

All other concrete types are rejected: BRepSolid, Circle, CircularString,
Clothoid, CompoundCurve, CompoundSurface, CurvePolygon, EllipticalCurve,
GeodesicString, MultiCurve, MultiSurface, NURBSCurve, PolyhedralSurface,
SpiralCurve, TIN, and Triangle. New types remain unsupported by default.

Unsupported types raise `UnsupportedSpatialTypeException` before their dimensions
or coordinate payloads are read, including inside nested geometry collections.
No curve is approximated, no structure is flattened, and no spatial information
is discarded to make a value encodable. Supported types retain the independent
XY, SRID, and EMPTY checks described above.

### Circular strings in WKT and EWKT

Circular strings retain every ordered control point, including shared arc
endpoints, repeated closing coordinates, and collinear points. No curve is
linearized or approximated. Empty curves retain their dimension marker.

```php
use LongitudeOne\SpatialEncoder\Strategy\EwktTextStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension3m\Geometry\CircularStringImmutable;

$curve = new CircularStringImmutable([[0, 0, 6], [1, 1, 7], [2, 0, 8]], 4326);

echo new EwktTextStrategy()->encode($curve);
// SRID=4326;CIRCULARSTRING M (0 0 6, 1 1 7, 2 0 8)
```

`WktTextStrategy` produces the same text without the `SRID=4326;` prefix.
For an empty XYM curve, it produces `CIRCULARSTRING M EMPTY`.
These strategies follow the circular-string text productions in
ISO/IEC CD 13249-3:201x(E), clause 5.1.57 (Committee Draft, 2009-01-16).
EWKT adds the existing nonzero-SRID prefix as a format extension.

### Compound curves in WKT and EWKT

Compound curves retain component order and boundaries. Linear components use
parenthesized coordinates without a `LINESTRING` keyword; circular components
retain their `CIRCULARSTRING` keyword and dimension marker. Components are
never flattened or linearized, and open endpoints and closing coordinates are preserved.

```php
use LongitudeOne\SpatialEncoder\Strategy\EwktTextStrategy;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\CircularStringImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\CompoundCurveImmutable;
use LongitudeOne\SpatialTypes\Types\Dimension2\Geometry\LineStringImmutable;

$curve = new CompoundCurveImmutable([
    new LineStringImmutable([[0, 0], [2, 0]], 4326),
    new CircularStringImmutable([[2, 0], [3, 1], [4, 0]], 4326),
], 4326);

echo new EwktTextStrategy()->encode($curve);
// SRID=4326;COMPOUNDCURVE ((0 0, 2 0), CIRCULARSTRING (2 0, 3 1, 4 0))
```

WKT omits the SRID prefix. EMPTY retains its dimension marker, for example
`COMPOUNDCURVE ZM EMPTY`. The syntax follows the compound-curve and single-curve
text productions in ISO/IEC CD 13249-3:201x(E), clause 5.1.57
(Committee Draft, 2009-01-16). EWKT adds the existing nonzero-SRID prefix.
CompoundCurve remains unsupported by the MySQL, MariaDB, and GeoJSON strategies.

### Circular strings in WKB and EWKB

Both binary strategies write the number of control points followed by every
ordered coordinate, without interpolating the curve. Closed, multi-arc, and
collinear circular strings retain their complete control-point sequences.

| Dimensions | WKB type | EWKB type before the optional SRID flag |
| --- | ---: | --- |
| XY | 8 | `0x00000008` |
| XYZ | 1008 | `0x80000008` |
| XYM | 2008 | `0x40000008` |
| XYZM | 3008 | `0xC0000008` |

WKB type identifiers and coordinate layouts follow ISO/IEC CD
13249-3:201x(E), clause 5.1.58 and Table 15 (Committee Draft, 2009-01-16).
EWKB follows the [PostGIS extension](https://github.com/postgis/postgis/blob/master/liblwgeom/lwout_wkb.c):
it adds the existing dimension flags and, for a nonzero outer SRID, the
`0x20000000` flag followed by the SRID. Collection members omit that SRID field.
The configured byte order applies to the header, point count, and ordinates.

An EMPTY circular string retains its dimension and writes an explicit unsigned
32-bit zero point count. This is the approved LongitudeOne compatibility
decision for both formats, consistent with existing binary point sequences.
It differs from the header-only EMPTY production in the available ISO draft,
clause 5.1.58, description r)–u). For example, an EMPTY XY curve with SRID zero
produces these complete hexadecimal representations:

| Byte order | WKB and EWKB |
| --- | --- |
| Little-endian (default) | `010800000000000000` |
| Big-endian | `000000000800000000` |

The executable [WKB](../tests/Unit/Strategy/Wkb/CircularStringTest.php) and
[EWKB](../tests/Unit/Strategy/Ewkb/CircularStringTest.php) fixtures cover these
zero counts, all four dimensions, both byte orders, and SRID handling.

### Compound curves in WKB and EWKB

Both strategies write a component count followed by each complete LineString
or CircularString binary geometry, including its own byte-order and type header.
Component order, boundaries, shared endpoints, open endpoints, and closing
coordinates are preserved without flattening or linearization.

| Dimensions | WKB type | EWKB type before the optional SRID flag |
| --- | ---: | --- |
| XY | 9 | `0x00000009` |
| XYZ | 1009 | `0x80000009` |
| XYM | 2009 | `0x40000009` |
| XYZM | 3009 | `0xC0000009` |

WKB follows the compound-curve productions and Table 15 in ISO/IEC CD
13249-3:201x(E), clause 5.1.58 (Committee Draft, 2009-01-16).
EWKB uses the [PostGIS extension](https://github.com/postgis/postgis/blob/master/liblwgeom/lwout_wkb.c).
The configured byte order applies to the parent and every component.
WKB omits all SRIDs; EWKB writes a nonzero SRID only on the outermost geometry,
including when a compound curve is nested in a geometry collection.

An EMPTY compound curve retains its dimensions and writes a uint32 zero
component count. This [approved LongitudeOne compatibility decision](https://github.com/longitude-one/spatial-encoder/issues/35#issuecomment-6976091064)
follows PostGIS behavior for both formats. It differs from the header-only
EMPTY production in the available ISO draft, clause 5.1.58, description v)–y).
Complete EMPTY XY encodings are:

| Format / SRID | Little-endian (default) | Big-endian |
| --- | --- | --- |
| WKB, SRID omitted | `010900000000000000` | `000000000900000000` |
| EWKB, SRID 0 | `010900000000000000` | `000000000900000000` |
| EWKB, SRID 4326 | `0109000020e610000000000000` | `0020000009000010e600000000` |

The executable [WKB](../tests/Unit/Strategy/Wkb/CompoundCurveTest.php) and
[EWKB](../tests/Unit/Strategy/Ewkb/CompoundCurveTest.php) fixtures cover these
outputs, all four dimensions, both byte orders, linear-only, circular-only,
and mixed components, open/closed curves, and nested collections.

### GeoJSON structures

The supported types are Point, LineString, Polygon, MultiPoint, MultiLineString,
MultiPolygon, and GeometryCollection, as defined by
[RFC 7946, section 3.1](https://www.rfc-editor.org/rfc/rfc7946#section-3.1).
Every other spatial type is rejected before its payload is read, including
CircularString, CompoundCurve, Triangle, TIN, and PolyhedralSurface.
This also applies to members of nested GeometryCollections. Curves are never
linearized, structures are never flattened, and unsupported types are never
converted to supported types. Future types are rejected by default.

Type support does not relax the independent dimension policy: XY and XYZ are
supported; XYM and XYZM raise `UnsupportedDimensionException`.

Empty geometries and collections are supported, but multi-geometries cannot
contain empty members. Non-empty lines require at least two positions.
Polygon exterior rings must have positive signed XY area and holes negative
signed XY area; zero-area rings are rejected. Rings are not repaired.
These checks do not establish topological validity.

Collections retain their order and nesting. Antimeridian crossings are preserved;
prepare any cutting or simplification required by your consumer before encoding.
The strategy returns geometry objects; compose Features in your application.

Unsupported dimensions, types, and incompatible structures raise the corresponding
`UnsupportedDimensionException`, `UnsupportedSpatialTypeException`, or
`UnsupportedGeometryStructureException`. GeoJSON encoding failures raise
`JsonEncodingException`, preserving the original exception. No partial JSON is returned.

## Examples and extension

See the executable [WKT](../tests/Unit/Strategy/Wkt/Examples/),
[WKB](../tests/Unit/Strategy/Wkb/Examples/),
[EWKB](../tests/Unit/Strategy/Ewkb/Examples/), and
[GeoJSON](../tests/Unit/Strategy/GeoJson/) examples.

To add a format, implement [StrategyInterface](../lib/Strategy/StrategyInterface.php)
and pass it to `Encoder`. See [Encoding tests](testing.md) for fixture guidance
and focused test commands.

See [Strategy configuration](strategy-configuration.md) for validated options and custom strategies.
