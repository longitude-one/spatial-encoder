# Changelog

All notable changes to this project will be documented in this file. See [commit-and-tag-version](https://github.com/absolute-version/commit-and-tag-version) for commit guidelines.

## 1.0.0-RC.4 (2026-12-20)

### Dependency changes

* Adopt Spatial Core 2.0.1 or later in the 2.x series ([#68](https://github.com/longitude-one/spatial-encoder/pull/68)).
* Require Spatial Types 1.0.1 or later and test PHP 8.6 ([#69](https://github.com/longitude-one/spatial-encoder/pull/69)).

## 1.0.0-RC.3 (2026-12-12)

### ✨ New Features — 1.0.0-RC.3

* add strategy configuration support via Symfony OptionsResolver ([a20219e](https://github.com/longitude-one/spatial-encoder/commit/a20219e44f1d97ae35b98096d469896da55dcc3a))
* Add WKT strategy tests for various geometry types and dimensions ([17f200c](https://github.com/longitude-one/spatial-encoder/commit/17f200cebbae56920007ab960553d1f9f6e93698))
* EWKB is now compliant with all known types and all dimensions ([f8279a7](https://github.com/longitude-one/spatial-encoder/commit/f8279a7b13a447a2e9415cc4da119830c8b6cd9d))
* **geojson:** encode LineString geometries ([9995f1a](https://github.com/longitude-one/spatial-encoder/commit/9995f1a2f85c510038ded8f0e5344e96780bc71e))
* **geojson:** encode MultiLineString geometries ([64acd24](https://github.com/longitude-one/spatial-encoder/commit/64acd247bc3055b84b0bdd00cf71738da5c4f93f))
* **geojson:** encode MultiPoint geometries ([821239f](https://github.com/longitude-one/spatial-encoder/commit/821239f28a7242a85483a81979efb70adca97b97))
* **geojson:** encode MultiPolygon geometries ([d8cebd1](https://github.com/longitude-one/spatial-encoder/commit/d8cebd157884bdaf7049763a9f1304a318e4903f))
* **geojson:** encode points and add shared exception contracts ([975f73e](https://github.com/longitude-one/spatial-encoder/commit/975f73e2c588bf0ed4ba1ec8575b838f52eb6ea4))
* **geojson:** encode polygons with approved ring orientation checks ([b15225f](https://github.com/longitude-one/spatial-encoder/commit/b15225f47da5fe2252c680682d4d7da89d315381))
* **geojson:** preserve geometry collection structure ([2f6c9e9](https://github.com/longitude-one/spatial-encoder/commit/2f6c9e91203020b02465d6fd157317e2847d3c26))
* Implement EWKT strategy with SRID prefix and add corresponding tests ([09bb9cb](https://github.com/longitude-one/spatial-encoder/commit/09bb9cb1a507028d20993f8c271a60325efd1504))
* **mariadb:** encode internal geometry format ([c224010](https://github.com/longitude-one/spatial-encoder/commit/c22401091e36b0c2df81d2177d0b03d5c01a474f))
* **sql-server:** encode native spatial values ([8f0bd7d](https://github.com/longitude-one/spatial-encoder/commit/8f0bd7de628953bdc685faff8d4b887c3fad6d5f))
* WKB is now compliant with all known types and dimensions ([92f00b3](https://github.com/longitude-one/spatial-encoder/commit/92f00b39a591686068dbbcd768d0edb6bc6ecaa4))
* **wkb:** configure byte order for WKB and EWKB ([d52474a](https://github.com/longitude-one/spatial-encoder/commit/d52474ad609ed659c25b43f287dc42e4a556642d))
* **wkb:** encode circular strings in WKB and EWKB ([f4b8df3](https://github.com/longitude-one/spatial-encoder/commit/f4b8df3299ececbd2f52f982afbecfafcd6b3a8a)), closes [#34](https://github.com/longitude-one/spatial-encoder/issues/34)
* **wkb:** encode WKB and EWKB in big-endian order ([0929bb8](https://github.com/longitude-one/spatial-encoder/commit/0929bb81132fecb27c77190f19b527a757b8a05a))
* **wkb:** support compound curve binary encoding ([6f49489](https://github.com/longitude-one/spatial-encoder/commit/6f49489a80f6d6ab87dfe0c5310786cefec009b5)), closes [#35](https://github.com/longitude-one/spatial-encoder/issues/35)
* **wkt:** encode circular strings in WKT and EWKT ([39434ce](https://github.com/longitude-one/spatial-encoder/commit/39434ce6c30bc02c4b3b5df2694ad0e13bbaea57))
* **wkt:** support compound curve encoding ([8a7e48c](https://github.com/longitude-one/spatial-encoder/commit/8a7e48c6bd233046f414e68413a7078770d2d924)), references [#33](https://github.com/longitude-one/spatial-encoder/issues/33)

### 🐛 Bug Fixes — 1.0.0-RC.3

* enforce MySQL spatial type restrictions and add validation tests for unsupported dimensions and empty geometries ([1873b86](https://github.com/longitude-one/spatial-encoder/commit/1873b866b07999ed571e37e9487867e1b1ba3f25))
* Ensure SRID is always packed correctly in writeSrid method ([b558a01](https://github.com/longitude-one/spatial-encoder/commit/b558a01ebd2e2bc151150e5052fb79a8a553f005))
* Fix import of two-dimensional points ([7d357aa](https://github.com/longitude-one/spatial-encoder/commit/7d357aa6ee16cc4bf59c5b4066ded782c89d3563))
* MySQLGeometryEncoder and MySQLPointEncoder to remove SRID and long/lat inversion. ([664aebf](https://github.com/longitude-one/spatial-encoder/commit/664aebfab60ebf83e8390740152a86ed927c40cc))
* **mysql:** reject unsupported types before inspecting payloads ([ee76ed3](https://github.com/longitude-one/spatial-encoder/commit/ee76ed302724e704551c964261fea77805f7295f))
* **sql-server:** preserve empty Point members in collection WKT ([e0be27d](https://github.com/longitude-one/spatial-encoder/commit/e0be27d61f56864bd3ca6a46fdf01f0a3e1d749e)),
  references [#64](https://github.com/longitude-one/spatial-encoder/issues/64)
* Update MySQL encoders to use explicit little-endian packing for consistency ([8290d28](https://github.com/longitude-one/spatial-encoder/commit/8290d28d7973041191ed26de6abd69e4cb0b2120))

### ♻️ Refactoring — 1.0.0-RC.3

* reorganize quality tools and update configuration files ([e0757d2](https://github.com/longitude-one/spatial-encoder/commit/e0757d2a9a856f9339afe480d0cf957b423ff2f5))
* Replace TypeEnum with GeometryTypeEnum in binary strategy classes ([579b1c3](https://github.com/longitude-one/spatial-encoder/commit/579b1c3ebd66ce5b05859eed2927d72fe86fd61d))
* **tests:** Refactor WKT encoding tests to use `self::assertSame` for consistency ([6d20a91](https://github.com/longitude-one/spatial-encoder/commit/6d20a911730f5c9b700a6912d2d9187b9eaddb61))
* update CI configuration, improve coverage reporting, and enhance quality tool commands ([9935a84](https://github.com/longitude-one/spatial-encoder/commit/9935a8403ae670c670395df69ff99749fbf8eae5))
* Update geometry object instantiation to use constructor for SRID ([fd8e9b6](https://github.com/longitude-one/spatial-encoder/commit/fd8e9b60da6b5da96acc64925293a7068b82ffef))
* Update GeometryCollection instantiation to use constructor for points and lines ([c2557a8](https://github.com/longitude-one/spatial-encoder/commit/c2557a890f5eec054390c99722ef12074b34e7e3))
* **wkb:** adopt shared core correspondences ([3a10bf9](https://github.com/longitude-one/spatial-encoder/commit/3a10bf9fe2d1bd1440a3e8e09425fe32944cedf4))

### 📚 Documentation — 1.0.0-RC.3

* allow development of in-progress work items ([f180bac](https://github.com/longitude-one/spatial-encoder/commit/f180bacd6d5dbc8d6c5706d54b0a2f2221a73521))
* expand repository guidelines for AI agent responsibilities and spatial standards ([1123998](https://github.com/longitude-one/spatial-encoder/commit/1123998b1ce106183d2a0607e82f5a914202590e))
* format GeoJsonStrategy entry for consistency in strategies table ([c437cc9](https://github.com/longitude-one/spatial-encoder/commit/c437cc9fd664de53538644269cda7ddf79ce23f6))
* **sql-server:** clarify native V1 encoding preconditions ([75c5364](https://github.com/longitude-one/spatial-encoder/commit/75c53643d1875fa3b3491b80437f86848d4bc3c2)),
  references [#62](https://github.com/longitude-one/spatial-encoder/issues/62)
* **sql-server:** explain Geography V1 validity-bit deviation ([443be59](https://github.com/longitude-one/spatial-encoder/commit/443be59c4f8578ac6512ce70c6da8885a41c22ea)),
  references [#62](https://github.com/longitude-one/spatial-encoder/issues/62)
* update CONTRIBUTING.md and add README files for quality tools and tests ([a6d558f](https://github.com/longitude-one/spatial-encoder/commit/a6d558f2f93403598b863957b06e175782882a99))

### 👷 CI/CD — 1.0.0-RC.3

* add 'dom' extension to CI configuration for improved functionality ([899ff63](https://github.com/longitude-one/spatial-encoder/commit/899ff631fd19158c1cbdbc3ca905acf9be68cd34))
* require integration validation before release tagging ([f7adb30](https://github.com/longitude-one/spatial-encoder/commit/f7adb300375ee6b63cf4deddcbf015a4b25887f5))
* Update cache keys for Composer dependencies to PHP 8.4 ([4223075](https://github.com/longitude-one/spatial-encoder/commit/4223075008097511fb6c7a4aeecfcfda319ac917))
* update CI configuration, add phpunit.ci.xml for coverage, and enhance documentation ([183164f](https://github.com/longitude-one/spatial-encoder/commit/183164fd8fd8ece0e6972b4b9745dc2e9af658fc))
* Update workflow to trigger on push and pull request events for PHP 8.5 tests ([26fe2d7](https://github.com/longitude-one/spatial-encoder/commit/26fe2d7278ee839c1baa08f694e932799d025859))

### 🔧 Maintenance — 1.0.0-RC.3

* add a blank line at the beginning of coverage-check.php for improved readability ([dfb94fe](https://github.com/longitude-one/spatial-encoder/commit/dfb94fe829d76d681e6f05c26ad255e4578ba85c))
* add ext-dom as a development requirement in composer.json ([1be07af](https://github.com/longitude-one/spatial-encoder/commit/1be07af5e3abdfcbbc8427e57da176ab34f1e822))
* add newline at the beginning of multiple files for consistency ([fca898a](https://github.com/longitude-one/spatial-encoder/commit/fca898a5b66d040f3ab22d662eab523ef67c2e93))
* Add pull request template for consistent submission guidelines ([f7b76c4](https://github.com/longitude-one/spatial-encoder/commit/f7b76c4509c2f25bd6824bf741e4a686b2eb8769))
* Add repository guidelines for project structure, documentation, testing, and commit practices ([02484a9](https://github.com/longitude-one/spatial-encoder/commit/02484a908a12b742b2e606058ca90dcd9c86e5b9))
* **dependencies:** migrate spatial-types test fixtures to immutable classes ([01cfc3b](https://github.com/longitude-one/spatial-encoder/commit/01cfc3bb97e146eedb26c4d02df1fd3960f4867b))
* **release:** v1.0.0-RC.0 🎉 ([73c55f3](https://github.com/longitude-one/spatial-encoder/commit/73c55f338c64b3037006a1b6d86c00943c4a7426))
* **release:** v1.0.0-RC.2 🎉 ([fb93452](https://github.com/longitude-one/spatial-encoder/commit/fb93452caf5758112ee4f5616caa913dcbb6c1ef))
* Remove Docker-related content and add serialization strategies documentation ([1eeeb1d](https://github.com/longitude-one/spatial-encoder/commit/1eeeb1d0400087fe98396757f9a2498bdea86f92))
* remove no longer useful docker tools ([6e2ba85](https://github.com/longitude-one/spatial-encoder/commit/6e2ba8552a498881e8a61358d797fc845acebd3d))
* Rename SpatialWriter to SpatialEncoder and update the API contract to use encode instead of convert ([b35b5f2](https://github.com/longitude-one/spatial-encoder/commit/b35b5f2400b84406b65ee25377b5cfed1c30197d))
* update .gitattributes to improve export-ignore rules and maintain consistency ([389c064](https://github.com/longitude-one/spatial-encoder/commit/389c064c4d6e3c38d02594e004c073fb553df102))
* update documentation and formatting for consistency and clarity ([37614f0](https://github.com/longitude-one/spatial-encoder/commit/37614f03fe26e4691708d3983069ba91cab6ea3c))
* update file headers to reflect project name and copyright information ([cca934b](https://github.com/longitude-one/spatial-encoder/commit/cca934b9ed1abf677ad1780ac2c11b0f3fd7f0e0))
* Update from psr-0 to psr-4. ([a19da36](https://github.com/longitude-one/spatial-encoder/commit/a19da36f014999c35e0b0c97c3edc10c9e1e75b2))
* update README installation command to allow version range and add versioning context to configuration ([b5ac6d9](https://github.com/longitude-one/spatial-encoder/commit/b5ac6d9db6d1a5b7c017e724bbc9b642a8e6858d))
* Update README installation command to specify version and add version updater script ([564ba9b](https://github.com/longitude-one/spatial-encoder/commit/564ba9b80e6fafd0da259fc95a2d246c6ed3a9c7))
* update README updater to modify installation example and documentation version ([79391fa](https://github.com/longitude-one/spatial-encoder/commit/79391fab7c3d696053aa6baf8f15b88acc79381b))
* Update repository references from spatial-writer to spatial-encoder in README and workflow ([351efde](https://github.com/longitude-one/spatial-encoder/commit/351efde167a3c1a42f15df3a4e51cf537eb21a75))

### 📊​ Quality tools — 1.0.0-RC.3

* **PHP-CS-FIXER:** update PHP-CS-Fixer configuration ([fa3f3f2](https://github.com/longitude-one/spatial-encoder/commit/fa3f3f2032a300f7dd9cab862d5caee3eeb257fd))
* **PHP-cs-fixer:** Upgrade Files with new PHP-CS-FIXER rules ([a1b92fc](https://github.com/longitude-one/spatial-encoder/commit/a1b92fcc3c8dfb8af54c924fb085ccc9de05b038))
* **PHP-cs-fixer:** Upgrade PHP-CS-FIXER rules ([af8c07f](https://github.com/longitude-one/spatial-encoder/commit/af8c07f8c79b838df8874882bbac007bdac3151a))
* **PHP-mess-detector:** Upgrade to PHP-MD 3.0.0 ([5943aef](https://github.com/longitude-one/spatial-encoder/commit/5943aef0d860d035623f6ea20e98b7bc85db7176))
* **PHP-Stan:** Update phpstan dependencies and clean up configuration files ([3ca1f9f](https://github.com/longitude-one/spatial-encoder/commit/3ca1f9fde9f3e9563c01dd7cc400975ff30659e3))
* **PHPMD:** update PHP and PHPUnit migration rules to use auto configuration ([d39a696](https://github.com/longitude-one/spatial-encoder/commit/d39a696e80962f8835fd54b109be7061511a24ab))
* **PHPMD:** update ruleset configurations for improved code quality ([e31537e](https://github.com/longitude-one/spatial-encoder/commit/e31537e0b467b7bfb2d5e49b3a0980ff413991d8))

### 📗​ PHPUnit tests — 1.0.0-RC.3

* Add nested collection tests for MultiLineString, MultiPoint, and MultiPolygon with SRID 4326 ([17b0c78](https://github.com/longitude-one/spatial-encoder/commit/17b0c7864e5f5febee784edaaa61116ab894a6f2))
* **geojson:** cover empty MultiPoint members ([57259c9](https://github.com/longitude-one/spatial-encoder/commit/57259c9d82410770e38b42f654ea5d5f8233eaed))
* **geojson:** cover missing Point interface through writer ([d06a018](https://github.com/longitude-one/spatial-encoder/commit/d06a018e2e527c9f378697568cfb417111f24f7a))
* **geojson:** enforce explicit geometry type capabilities ([cfc59cd](https://github.com/longitude-one/spatial-encoder/commit/cfc59cd8792bb24a5bdd6bc29877d3fb6d21ba30))
* **wkt:** exercise compound curve exports through encoder ([4fe7aaa](https://github.com/longitude-one/spatial-encoder/commit/4fe7aaada15a616da95387c7f74c2eea9ee453be))

## 1.0.0-RC.2 (2026-12-09)

### ✨ New Features — 1.0.0-RC.2

* add strategy configuration support via Symfony OptionsResolver ([a20219e](https://github.com/longitude-one/spatial-encoder/commit/a20219e44f1d97ae35b98096d469896da55dcc3a))
* Add WKT strategy tests for various geometry types and dimensions ([17f200c](https://github.com/longitude-one/spatial-encoder/commit/17f200cebbae56920007ab960553d1f9f6e93698))
* EWKB is now compliant with all known types and all dimensions ([f8279a7](https://github.com/longitude-one/spatial-encoder/commit/f8279a7b13a447a2e9415cc4da119830c8b6cd9d))
* **geojson:** encode LineString geometries ([9995f1a](https://github.com/longitude-one/spatial-encoder/commit/9995f1a2f85c510038ded8f0e5344e96780bc71e))
* **geojson:** encode MultiLineString geometries ([64acd24](https://github.com/longitude-one/spatial-encoder/commit/64acd247bc3055b84b0bdd00cf71738da5c4f93f))
* **geojson:** encode MultiPoint geometries ([821239f](https://github.com/longitude-one/spatial-encoder/commit/821239f28a7242a85483a81979efb70adca97b97))
* **geojson:** encode MultiPolygon geometries ([d8cebd1](https://github.com/longitude-one/spatial-encoder/commit/d8cebd157884bdaf7049763a9f1304a318e4903f))
* **geojson:** encode points and add shared exception contracts ([975f73e](https://github.com/longitude-one/spatial-encoder/commit/975f73e2c588bf0ed4ba1ec8575b838f52eb6ea4))
* **geojson:** encode polygons with approved ring orientation checks ([b15225f](https://github.com/longitude-one/spatial-encoder/commit/b15225f47da5fe2252c680682d4d7da89d315381))
* **geojson:** preserve geometry collection structure ([2f6c9e9](https://github.com/longitude-one/spatial-encoder/commit/2f6c9e91203020b02465d6fd157317e2847d3c26))
* Implement EWKT strategy with SRID prefix and add corresponding tests ([09bb9cb](https://github.com/longitude-one/spatial-encoder/commit/09bb9cb1a507028d20993f8c271a60325efd1504))
* **mariadb:** encode internal geometry format ([c224010](https://github.com/longitude-one/spatial-encoder/commit/c22401091e36b0c2df81d2177d0b03d5c01a474f))
* WKB is now compliant with all known types and dimensions ([92f00b3](https://github.com/longitude-one/spatial-encoder/commit/92f00b39a591686068dbbcd768d0edb6bc6ecaa4))
* **wkb:** configure byte order for WKB and EWKB ([d52474a](https://github.com/longitude-one/spatial-encoder/commit/d52474ad609ed659c25b43f287dc42e4a556642d))
* **wkb:** encode circular strings in WKB and EWKB ([f4b8df3](https://github.com/longitude-one/spatial-encoder/commit/f4b8df3299ececbd2f52f982afbecfafcd6b3a8a)), closes [#34](https://github.com/longitude-one/spatial-encoder/issues/34)
* **wkb:** encode WKB and EWKB in big-endian order ([0929bb8](https://github.com/longitude-one/spatial-encoder/commit/0929bb81132fecb27c77190f19b527a757b8a05a))
* **wkb:** support compound curve binary encoding ([6f49489](https://github.com/longitude-one/spatial-encoder/commit/6f49489a80f6d6ab87dfe0c5310786cefec009b5)), closes [#35](https://github.com/longitude-one/spatial-encoder/issues/35)
* **wkt:** encode circular strings in WKT and EWKT ([39434ce](https://github.com/longitude-one/spatial-encoder/commit/39434ce6c30bc02c4b3b5df2694ad0e13bbaea57))
* **wkt:** support compound curve encoding ([8a7e48c](https://github.com/longitude-one/spatial-encoder/commit/8a7e48c6bd233046f414e68413a7078770d2d924)), references [#33](https://github.com/longitude-one/spatial-encoder/issues/33)

### 🐛 Bug Fixes — 1.0.0-RC.2

* enforce MySQL spatial type restrictions and add validation tests for unsupported dimensions and empty geometries ([1873b86](https://github.com/longitude-one/spatial-encoder/commit/1873b866b07999ed571e37e9487867e1b1ba3f25))
* Ensure SRID is always packed correctly in writeSrid method ([b558a01](https://github.com/longitude-one/spatial-encoder/commit/b558a01ebd2e2bc151150e5052fb79a8a553f005))
* Fix import of two-dimensional points ([7d357aa](https://github.com/longitude-one/spatial-encoder/commit/7d357aa6ee16cc4bf59c5b4066ded782c89d3563))
* MySQLGeometryEncoder and MySQLPointEncoder to remove SRID and long/lat inversion. ([664aebf](https://github.com/longitude-one/spatial-encoder/commit/664aebfab60ebf83e8390740152a86ed927c40cc))
* **mysql:** reject unsupported types before inspecting payloads ([ee76ed3](https://github.com/longitude-one/spatial-encoder/commit/ee76ed302724e704551c964261fea77805f7295f))
* Update MySQL encoders to use explicit little-endian packing for consistency ([8290d28](https://github.com/longitude-one/spatial-encoder/commit/8290d28d7973041191ed26de6abd69e4cb0b2120))

### ♻️ Refactoring — 1.0.0-RC.2

* reorganize quality tools and update configuration files ([e0757d2](https://github.com/longitude-one/spatial-encoder/commit/e0757d2a9a856f9339afe480d0cf957b423ff2f5))
* Replace TypeEnum with GeometryTypeEnum in binary strategy classes ([579b1c3](https://github.com/longitude-one/spatial-encoder/commit/579b1c3ebd66ce5b05859eed2927d72fe86fd61d))
* **tests:** Refactor WKT encoding tests to use `self::assertSame` for consistency ([6d20a91](https://github.com/longitude-one/spatial-encoder/commit/6d20a911730f5c9b700a6912d2d9187b9eaddb61))
* update CI configuration, improve coverage reporting, and enhance quality tool commands ([9935a84](https://github.com/longitude-one/spatial-encoder/commit/9935a8403ae670c670395df69ff99749fbf8eae5))
* Update geometry object instantiation to use constructor for SRID ([fd8e9b6](https://github.com/longitude-one/spatial-encoder/commit/fd8e9b60da6b5da96acc64925293a7068b82ffef))
* Update GeometryCollection instantiation to use constructor for points and lines ([c2557a8](https://github.com/longitude-one/spatial-encoder/commit/c2557a890f5eec054390c99722ef12074b34e7e3))
* **wkb:** adopt shared core correspondences ([3a10bf9](https://github.com/longitude-one/spatial-encoder/commit/3a10bf9fe2d1bd1440a3e8e09425fe32944cedf4))

### 📚 Documentation — 1.0.0-RC.2

* allow development of in-progress work items ([f180bac](https://github.com/longitude-one/spatial-encoder/commit/f180bacd6d5dbc8d6c5706d54b0a2f2221a73521))
* expand repository guidelines for AI agent responsibilities and spatial standards ([1123998](https://github.com/longitude-one/spatial-encoder/commit/1123998b1ce106183d2a0607e82f5a914202590e))
* format GeoJsonStrategy entry for consistency in strategies table ([c437cc9](https://github.com/longitude-one/spatial-encoder/commit/c437cc9fd664de53538644269cda7ddf79ce23f6))
* update CONTRIBUTING.md and add README files for quality tools and tests ([a6d558f](https://github.com/longitude-one/spatial-encoder/commit/a6d558f2f93403598b863957b06e175782882a99))

### 👷 CI/CD — 1.0.0-RC.2

* add 'dom' extension to CI configuration for improved functionality ([899ff63](https://github.com/longitude-one/spatial-encoder/commit/899ff631fd19158c1cbdbc3ca905acf9be68cd34))
* require integration validation before release tagging ([f7adb30](https://github.com/longitude-one/spatial-encoder/commit/f7adb300375ee6b63cf4deddcbf015a4b25887f5))
* Update cache keys for Composer dependencies to PHP 8.4 ([4223075](https://github.com/longitude-one/spatial-encoder/commit/4223075008097511fb6c7a4aeecfcfda319ac917))
* update CI configuration, add phpunit.ci.xml for coverage, and enhance documentation ([183164f](https://github.com/longitude-one/spatial-encoder/commit/183164fd8fd8ece0e6972b4b9745dc2e9af658fc))
* Update workflow to trigger on push and pull request events for PHP 8.5 tests ([26fe2d7](https://github.com/longitude-one/spatial-encoder/commit/26fe2d7278ee839c1baa08f694e932799d025859))

### 🔧 Maintenance — 1.0.0-RC.2

* add a blank line at the beginning of coverage-check.php for improved readability ([dfb94fe](https://github.com/longitude-one/spatial-encoder/commit/dfb94fe829d76d681e6f05c26ad255e4578ba85c))
* add ext-dom as a development requirement in composer.json ([1be07af](https://github.com/longitude-one/spatial-encoder/commit/1be07af5e3abdfcbbc8427e57da176ab34f1e822))
* add newline at the beginning of multiple files for consistency ([fca898a](https://github.com/longitude-one/spatial-encoder/commit/fca898a5b66d040f3ab22d662eab523ef67c2e93))
* Add pull request template for consistent submission guidelines ([f7b76c4](https://github.com/longitude-one/spatial-encoder/commit/f7b76c4509c2f25bd6824bf741e4a686b2eb8769))
* Add repository guidelines for project structure, documentation, testing, and commit practices ([02484a9](https://github.com/longitude-one/spatial-encoder/commit/02484a908a12b742b2e606058ca90dcd9c86e5b9))
* **dependencies:** migrate spatial-types test fixtures to immutable classes ([01cfc3b](https://github.com/longitude-one/spatial-encoder/commit/01cfc3bb97e146eedb26c4d02df1fd3960f4867b))
* **release:** v1.0.0-RC.0 🎉 ([73c55f3](https://github.com/longitude-one/spatial-encoder/commit/73c55f338c64b3037006a1b6d86c00943c4a7426))
* Remove Docker-related content and add serialization strategies documentation ([1eeeb1d](https://github.com/longitude-one/spatial-encoder/commit/1eeeb1d0400087fe98396757f9a2498bdea86f92))
* remove no longer useful docker tools ([6e2ba85](https://github.com/longitude-one/spatial-encoder/commit/6e2ba8552a498881e8a61358d797fc845acebd3d))
* Rename SpatialWriter to SpatialEncoder and update the API contract to use encode instead of convert ([b35b5f2](https://github.com/longitude-one/spatial-encoder/commit/b35b5f2400b84406b65ee25377b5cfed1c30197d))
* update .gitattributes to improve export-ignore rules and maintain consistency ([389c064](https://github.com/longitude-one/spatial-encoder/commit/389c064c4d6e3c38d02594e004c073fb553df102))
* update documentation and formatting for consistency and clarity ([37614f0](https://github.com/longitude-one/spatial-encoder/commit/37614f03fe26e4691708d3983069ba91cab6ea3c))
* update file headers to reflect project name and copyright information ([cca934b](https://github.com/longitude-one/spatial-encoder/commit/cca934b9ed1abf677ad1780ac2c11b0f3fd7f0e0))
* Update from psr-0 to psr-4. ([a19da36](https://github.com/longitude-one/spatial-encoder/commit/a19da36f014999c35e0b0c97c3edc10c9e1e75b2))
* update README installation command to allow version range and add versioning context to configuration ([b5ac6d9](https://github.com/longitude-one/spatial-encoder/commit/b5ac6d9db6d1a5b7c017e724bbc9b642a8e6858d))
* Update README installation command to specify version and add version updater script ([564ba9b](https://github.com/longitude-one/spatial-encoder/commit/564ba9b80e6fafd0da259fc95a2d246c6ed3a9c7))
* update README updater to modify installation example and documentation version ([79391fa](https://github.com/longitude-one/spatial-encoder/commit/79391fab7c3d696053aa6baf8f15b88acc79381b))
* Update repository references from spatial-writer to spatial-encoder in README and workflow ([351efde](https://github.com/longitude-one/spatial-encoder/commit/351efde167a3c1a42f15df3a4e51cf537eb21a75))

### 📊​ Quality tools — 1.0.0-RC.2

* **PHP-CS-FIXER:** update PHP-CS-Fixer configuration ([fa3f3f2](https://github.com/longitude-one/spatial-encoder/commit/fa3f3f2032a300f7dd9cab862d5caee3eeb257fd))
* **PHP-cs-fixer:** Upgrade Files with new PHP-CS-FIXER rules ([a1b92fc](https://github.com/longitude-one/spatial-encoder/commit/a1b92fcc3c8dfb8af54c924fb085ccc9de05b038))
* **PHP-cs-fixer:** Upgrade PHP-CS-FIXER rules ([af8c07f](https://github.com/longitude-one/spatial-encoder/commit/af8c07f8c79b838df8874882bbac007bdac3151a))
* **PHP-mess-detector:** Upgrade to PHP-MD 3.0.0 ([5943aef](https://github.com/longitude-one/spatial-encoder/commit/5943aef0d860d035623f6ea20e98b7bc85db7176))
* **PHP-Stan:** Update phpstan dependencies and clean up configuration files ([3ca1f9f](https://github.com/longitude-one/spatial-encoder/commit/3ca1f9fde9f3e9563c01dd7cc400975ff30659e3))
* **PHPMD:** update PHP and PHPUnit migration rules to use auto configuration ([d39a696](https://github.com/longitude-one/spatial-encoder/commit/d39a696e80962f8835fd54b109be7061511a24ab))
* **PHPMD:** update ruleset configurations for improved code quality ([e31537e](https://github.com/longitude-one/spatial-encoder/commit/e31537e0b467b7bfb2d5e49b3a0980ff413991d8))

### 📗​ PHPUnit tests — 1.0.0-RC.2

* Add nested collection tests for MultiLineString, MultiPoint, and MultiPolygon with SRID 4326 ([17b0c78](https://github.com/longitude-one/spatial-encoder/commit/17b0c7864e5f5febee784edaaa61116ab894a6f2))
* **geojson:** cover empty MultiPoint members ([57259c9](https://github.com/longitude-one/spatial-encoder/commit/57259c9d82410770e38b42f654ea5d5f8233eaed))
* **geojson:** cover missing Point interface through writer ([d06a018](https://github.com/longitude-one/spatial-encoder/commit/d06a018e2e527c9f378697568cfb417111f24f7a))
* **geojson:** enforce explicit geometry type capabilities ([cfc59cd](https://github.com/longitude-one/spatial-encoder/commit/cfc59cd8792bb24a5bdd6bc29877d3fb6d21ba30))
* **wkt:** exercise compound curve exports through encoder ([4fe7aaa](https://github.com/longitude-one/spatial-encoder/commit/4fe7aaada15a616da95387c7f74c2eea9ee453be))

## 1.0.0-RC.0 (2026-09-22)

### ✨ New Features

* Add WKT strategy tests for various geometry types and dimensions ([17f200c](https://github.com/longitude-one/spatial-encoder/commit/17f200cebbae56920007ab960553d1f9f6e93698))
* EWKB is now compliant with all known types and all dimensions ([f8279a7](https://github.com/longitude-one/spatial-encoder/commit/f8279a7b13a447a2e9415cc4da119830c8b6cd9d))
* **geojson:** encode LineString geometries ([9995f1a](https://github.com/longitude-one/spatial-encoder/commit/9995f1a2f85c510038ded8f0e5344e96780bc71e))
* **geojson:** encode MultiLineString geometries ([64acd24](https://github.com/longitude-one/spatial-encoder/commit/64acd247bc3055b84b0bdd00cf71738da5c4f93f))
* **geojson:** encode MultiPoint geometries ([821239f](https://github.com/longitude-one/spatial-encoder/commit/821239f28a7242a85483a81979efb70adca97b97))
* **geojson:** encode MultiPolygon geometries ([d8cebd1](https://github.com/longitude-one/spatial-encoder/commit/d8cebd157884bdaf7049763a9f1304a318e4903f))
* **geojson:** encode points and add shared exception contracts ([975f73e](https://github.com/longitude-one/spatial-encoder/commit/975f73e2c588bf0ed4ba1ec8575b838f52eb6ea4))
* **geojson:** encode polygons with approved ring orientation checks ([b15225f](https://github.com/longitude-one/spatial-encoder/commit/b15225f47da5fe2252c680682d4d7da89d315381))
* **geojson:** preserve geometry collection structure ([2f6c9e9](https://github.com/longitude-one/spatial-encoder/commit/2f6c9e91203020b02465d6fd157317e2847d3c26))
* Implement EWKT strategy with SRID prefix and add corresponding tests ([09bb9cb](https://github.com/longitude-one/spatial-encoder/commit/09bb9cb1a507028d20993f8c271a60325efd1504))
* WKB is now compliant with all known types and dimensions ([92f00b3](https://github.com/longitude-one/spatial-encoder/commit/92f00b39a591686068dbbcd768d0edb6bc6ecaa4))

### 🐛 Bug Fixes

* enforce MySQL spatial type restrictions and add validation tests for unsupported dimensions and empty geometries ([1873b86](https://github.com/longitude-one/spatial-encoder/commit/1873b866b07999ed571e37e9487867e1b1ba3f25))
* Ensure SRID is always packed correctly in writeSrid method ([b558a01](https://github.com/longitude-one/spatial-encoder/commit/b558a01ebd2e2bc151150e5052fb79a8a553f005))
* Fix import of two-dimensional points ([7d357aa](https://github.com/longitude-one/spatial-encoder/commit/7d357aa6ee16cc4bf59c5b4066ded782c89d3563))
* MySQLGeometryEncoder and MySQLPointEncoder to remove SRID and long/lat inversion. ([664aebf](https://github.com/longitude-one/spatial-encoder/commit/664aebfab60ebf83e8390740152a86ed927c40cc))
* Update MySQL encoders to use explicit little-endian packing for consistency ([8290d28](https://github.com/longitude-one/spatial-encoder/commit/8290d28d7973041191ed26de6abd69e4cb0b2120))

### ♻️ Refactoring

* Replace TypeEnum with GeometryTypeEnum in binary strategy classes ([579b1c3](https://github.com/longitude-one/spatial-encoder/commit/579b1c3ebd66ce5b05859eed2927d72fe86fd61d))
* Update geometry object instantiation to use constructor for SRID ([fd8e9b6](https://github.com/longitude-one/spatial-encoder/commit/fd8e9b60da6b5da96acc64925293a7068b82ffef))
* Update GeometryCollection instantiation to use constructor for points and lines ([c2557a8](https://github.com/longitude-one/spatial-encoder/commit/c2557a890f5eec054390c99722ef12074b34e7e3))

### 📚 Documentation

* expand repository guidelines for AI agent responsibilities and spatial standards ([1123998](https://github.com/longitude-one/spatial-encoder/commit/1123998b1ce106183d2a0607e82f5a914202590e))
* format GeoJsonStrategy entry for consistency in strategies table ([c437cc9](https://github.com/longitude-one/spatial-encoder/commit/c437cc9fd664de53538644269cda7ddf79ce23f6))

### 👷 CI/CD

* Update cache keys for Composer dependencies to PHP 8.4 ([4223075](https://github.com/longitude-one/spatial-encoder/commit/4223075008097511fb6c7a4aeecfcfda319ac917))
* Update workflow to trigger on push and pull request events for PHP 8.5 tests ([26fe2d7](https://github.com/longitude-one/spatial-encoder/commit/26fe2d7278ee839c1baa08f694e932799d025859))

### 🔧 Maintenance

* Add pull request template for consistent submission guidelines ([f7b76c4](https://github.com/longitude-one/spatial-encoder/commit/f7b76c4509c2f25bd6824bf741e4a686b2eb8769))
* Add repository guidelines for project structure, documentation, testing, and commit practices ([02484a9](https://github.com/longitude-one/spatial-encoder/commit/02484a908a12b742b2e606058ca90dcd9c86e5b9))
* Remove Docker-related content and add serialization strategies documentation ([1eeeb1d](https://github.com/longitude-one/spatial-encoder/commit/1eeeb1d0400087fe98396757f9a2498bdea86f92))
* remove no longer useful docker tools ([6e2ba85](https://github.com/longitude-one/spatial-encoder/commit/6e2ba8552a498881e8a61358d797fc845acebd3d))
* Rename SpatialWriter to SpatialEncoder and update the API contract to use encode instead of convert ([b35b5f2](https://github.com/longitude-one/spatial-encoder/commit/b35b5f2400b84406b65ee25377b5cfed1c30197d))
* Update from psr-0 to psr-4. ([a19da36](https://github.com/longitude-one/spatial-encoder/commit/a19da36f014999c35e0b0c97c3edc10c9e1e75b2))
* Update README installation command to specify version and add version updater script ([564ba9b](https://github.com/longitude-one/spatial-encoder/commit/564ba9b80e6fafd0da259fc95a2d246c6ed3a9c7))
* Update repository references from spatial-writer to spatial-encoder in README and workflow ([351efde](https://github.com/longitude-one/spatial-encoder/commit/351efde167a3c1a42f15df3a4e51cf537eb21a75))

### 📗​ PHPUnit tests

* Add nested collection tests for MultiLineString, MultiPoint, and MultiPolygon with SRID 4326 ([17b0c78](https://github.com/longitude-one/spatial-encoder/commit/17b0c7864e5f5febee784edaaa61116ab894a6f2))
* **geojson:** cover empty MultiPoint members ([57259c9](https://github.com/longitude-one/spatial-encoder/commit/57259c9d82410770e38b42f654ea5d5f8233eaed))
* **geojson:** cover missing Point interface through writer ([d06a018](https://github.com/longitude-one/spatial-encoder/commit/d06a018e2e527c9f378697568cfb417111f24f7a))
