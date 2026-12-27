<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * MySQL refuses index and foreign key names longer than 64 characters. SQLite does not, so a long
 * name passes locally and then fails on the real database. This test catches it on any driver.
 */
it('keeps every index and foreign key name within the MySQL 64 character limit', function () {
    $tooLong = [];
    foreach (Schema::getTables() as $table) {
        $name = $table['name'];
        foreach (Schema::getIndexes($name) as $index) {
            if (strlen((string) $index['name']) > 64) {
                $tooLong[] = "{$name}.{$index['name']}";
            }
        }
        foreach (Schema::getForeignKeys($name) as $foreignKey) {
            if (isset($foreignKey['name']) && strlen((string) $foreignKey['name']) > 64) {
                $tooLong[] = "{$name}.{$foreignKey['name']}";
            }
        }
    }

    expect($tooLong)->toBe([]);
});
