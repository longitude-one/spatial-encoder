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

namespace LongitudeOne\SpatialEncoder;

use LongitudeOne\SpatialEncoder\Exception\UnsupportedSpatialTypeException;
use LongitudeOne\SpatialEncoder\Strategy\StrategyInterface;
use LongitudeOne\SpatialTypes\Interfaces\SpatialInterface;

/**
 * Encoder class.
 * This class is the main class of the library.
 */
class Encoder implements EncoderInterface
{
    /**
     * Encoder constructor.
     *
     * @param StrategyInterface $strategy The encodeer
     */
    public function __construct(private StrategyInterface $strategy)
    {
    }

    /**
     * Encode a spatial interface to a format specified by the internal adapter.
     *
     * @param SpatialInterface $spatial The spatial interface to encode
     *
     * @return mixed the encoded spatial interface in the format specified by the strategy
     *
     * @throws UnsupportedSpatialTypeException when the spatial type is not supported
     */
    public function encode(SpatialInterface $spatial): mixed
    {
        return $this->strategy->encode($spatial);
    }

    /**
     * Get the current strategy.
     */
    public function getStrategy(): StrategyInterface
    {
        return $this->strategy;
    }

    /**
     * Set a new strategy to use.
     *
     * @param StrategyInterface $strategy the strategy to use
     *
     * @return self the current instance
     */
    public function setStrategy(StrategyInterface $strategy): self
    {
        $this->strategy = $strategy;

        return $this;
    }
}
