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

namespace LongitudeOne\SpatialEncoder\Strategy;

use LongitudeOne\SpatialEncoder\Exception\UnsupportedDimensionException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialInterfaceException;
use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialEncoder\Strategy\MySQL\MySQLGeometryEncoder;
use LongitudeOne\SpatialEncoder\Strategy\MySQL\MySQLHeaderEncoder;
use LongitudeOne\SpatialEncoder\Strategy\MySQL\MySQLPointEncoder;
use LongitudeOne\SpatialEncoder\Strategy\MySQL\MySQLTypeEncoder;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Encodes the shared MySQL and MariaDB internal geometry format.
 *
 * @internal
 */
abstract class AbstractMySQLMariaDbEncoderStrategy extends AbstractConfigurableStrategy implements StrategyInterface
{
    /**
     * @var MySQLGeometryEncoder encoder for MySQL geometry coordinate payloads
     */
    private MySQLGeometryEncoder $geometryEncoder;

    /**
     * @var MySQLHeaderEncoder encoder for MySQL binary headers
     */
    private MySQLHeaderEncoder $headerEncoder;

    /**
     * @var MySQLTypeEncoder encoder for MySQL geometry types
     */
    private MySQLTypeEncoder $typeEncoder;

    /**
     * Create a strategy for the shared MySQL and MariaDB internal format.
     *
     * @param array<string, mixed> $options strategy-specific configuration
     */
    public function __construct(array $options = [])
    {
        parent::__construct($options);
        $this->headerEncoder = new MySQLHeaderEncoder();
        $this->typeEncoder = new MySQLTypeEncoder();
        $this->geometryEncoder = new MySQLGeometryEncoder(
            $this->headerEncoder,
            $this->typeEncoder,
            new MySQLPointEncoder(),
        );
    }

    /**
     * Encode a spatial interface to the shared MySQL and MariaDB internal format.
     *
     * @param SpatialInterface $spatial the spatial interface to encode
     *
     * @return string a binary string representing the spatial interface in the shared MySQL and MariaDB internal format
     *
     * @throws UnsupportedDimensionException        when coordinates include Z or M
     * @throws UnsupportedSpatialInterfaceException when the spatial interface is not supported
     * @throws UnsupportedSpatialTypeException      when the spatial type is not supported
     */
    public function encode(SpatialInterface $spatial): string
    {
        return $this->headerEncoder->writeSrid($spatial->getSrid())
            .$this->headerEncoder->writeByteOrder()
            .$this->typeEncoder->writeType($spatial)
            .$this->geometryEncoder->writeCoordinates($spatial);
    }
}
