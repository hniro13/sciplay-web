<?php

namespace Tests\Unit;

use App\Services\CircuitSimulationEngine;
use PHPUnit\Framework\TestCase;

class CircuitSimulationEngineTest extends TestCase
{
    private CircuitSimulationEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new CircuitSimulationEngine;
    }

    public function test_e1_1_parallel_bulbs_shine_brighter_than_series_bulbs_with_same_components(): void
    {
        $series = $this->engine->evaluate([
            'circuit_type' => 'series',
            'dry_cells' => 2,
            'bulbs' => 2,
            'main_switch_closed' => true,
        ], 'E1.1');

        $parallel = $this->engine->evaluate([
            'circuit_type' => 'parallel',
            'dry_cells' => 2,
            'bulbs' => 2,
            'main_switch_closed' => true,
        ], 'E1.1');

        $this->assertGreaterThan($series['average_brightness_score'], $parallel['average_brightness_score']);
        $this->assertSame('Malap', $series['overall_brightness_label']);
        $this->assertSame('Cerah', $parallel['overall_brightness_label']);
    }

    public function test_e1_2_more_dry_cells_increases_brightness_in_series(): void
    {
        $oneCell = $this->engine->evaluate(['circuit_type' => 'series', 'dry_cells' => 1, 'bulbs' => 2], 'E1.2');
        $twoCells = $this->engine->evaluate(['circuit_type' => 'series', 'dry_cells' => 2, 'bulbs' => 2], 'E1.2');
        $threeCells = $this->engine->evaluate(['circuit_type' => 'series', 'dry_cells' => 3, 'bulbs' => 2], 'E1.2');

        $this->assertLessThan($twoCells['average_brightness_score'], $oneCell['average_brightness_score']);
        $this->assertLessThan($threeCells['average_brightness_score'], $twoCells['average_brightness_score']);
    }

    public function test_e1_3_more_bulbs_decreases_brightness_in_series(): void
    {
        $oneBulb = $this->engine->evaluate(['circuit_type' => 'series', 'dry_cells' => 2, 'bulbs' => 1], 'E1.3');
        $twoBulbs = $this->engine->evaluate(['circuit_type' => 'series', 'dry_cells' => 2, 'bulbs' => 2], 'E1.3');
        $threeBulbs = $this->engine->evaluate(['circuit_type' => 'series', 'dry_cells' => 2, 'bulbs' => 3], 'E1.3');

        $this->assertGreaterThan($twoBulbs['average_brightness_score'], $oneBulb['average_brightness_score']);
        $this->assertGreaterThan($threeBulbs['average_brightness_score'], $twoBulbs['average_brightness_score']);
    }

    public function test_e1_4_more_dry_cells_increases_brightness_in_parallel(): void
    {
        $oneCell = $this->engine->evaluate(['circuit_type' => 'parallel', 'dry_cells' => 1, 'bulbs' => 2], 'E1.4');
        $twoCells = $this->engine->evaluate(['circuit_type' => 'parallel', 'dry_cells' => 2, 'bulbs' => 2], 'E1.4');
        $threeCells = $this->engine->evaluate(['circuit_type' => 'parallel', 'dry_cells' => 3, 'bulbs' => 2], 'E1.4');

        $this->assertLessThan($twoCells['average_brightness_score'], $oneCell['average_brightness_score']);
        $this->assertLessThan($threeCells['average_brightness_score'], $twoCells['average_brightness_score']);
    }

    public function test_e1_5_adding_bulbs_in_parallel_keeps_brightness_identical(): void
    {
        $oneBulb = $this->engine->evaluate(['circuit_type' => 'parallel', 'dry_cells' => 2, 'bulbs' => 1], 'E1.5');
        $twoBulbs = $this->engine->evaluate(['circuit_type' => 'parallel', 'dry_cells' => 2, 'bulbs' => 2], 'E1.5');
        $threeBulbs = $this->engine->evaluate(['circuit_type' => 'parallel', 'dry_cells' => 2, 'bulbs' => 3], 'E1.5');

        $this->assertSame($oneBulb['average_brightness_score'], $twoBulbs['average_brightness_score']);
        $this->assertSame($twoBulbs['average_brightness_score'], $threeBulbs['average_brightness_score']);
        $this->assertSame('Cerah', $threeBulbs['overall_brightness_label']);
    }

    public function test_e1_6_switch_open_and_short_circuit_behavior_in_series_and_parallel(): void
    {
        $seriesOneSwitchOpen = $this->engine->evaluate([
            'circuit_type' => 'series',
            'dry_cells' => 2,
            'bulbs' => 2,
            'main_switch_closed' => true,
            'branch_switches' => [false, true],
        ], 'E1.6');

        $this->assertSame('open', $seriesOneSwitchOpen['circuit_status']);
        $this->assertFalse($seriesOneSwitchOpen['bulbs'][0]['is_lit']);
        $this->assertFalse($seriesOneSwitchOpen['bulbs'][1]['is_lit']);

        $parallelBranchOpen = $this->engine->evaluate([
            'circuit_type' => 'parallel',
            'dry_cells' => 2,
            'bulbs' => 2,
            'main_switch_closed' => true,
            'branch_switches' => [false, true],
        ], 'E1.6');

        $this->assertSame('closed', $parallelBranchOpen['circuit_status']);
        $this->assertFalse($parallelBranchOpen['bulbs'][0]['is_lit']);
        $this->assertTrue($parallelBranchOpen['bulbs'][1]['is_lit']);

        $shortCircuit = $this->engine->evaluate([
            'circuit_type' => 'parallel',
            'dry_cells' => 2,
            'bulbs' => 2,
            'main_switch_closed' => true,
            'short_circuit' => true,
        ], 'E1.6');

        $this->assertSame('short_circuit', $shortCircuit['circuit_status']);
        $this->assertTrue($shortCircuit['is_short_circuit']);
        $this->assertFalse($shortCircuit['bulbs'][0]['is_lit']);
        $this->assertFalse($shortCircuit['bulbs'][1]['is_lit']);
        $this->assertNotNull($shortCircuit['warning']);
    }
}
