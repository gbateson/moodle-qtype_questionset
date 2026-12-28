<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace qtype_questionset;

use core_component;

/**
 * Finds the question types that can be embedded in a question set, as well as the standard Cloze ones.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class embeddable_manager {
    /** @var embeddable_base[]|null the embeddable question types that have been found. */
    protected static ?array $embeddables = null;

    /**
     * Get all the embeddable question types, not including the standard Cloze ones.
     *
     * A class in the question type itself has priority over one in this plugin.
     *
     * @return embeddable_base[] the array keys are the names of the question types.
     */
    public static function get_all(): array {
        if (self::$embeddables === null) {
            self::$embeddables = [];
            foreach (array_keys(core_component::get_plugin_list('qtype')) as $qtype) {
                foreach (["\\qtype_{$qtype}\\questionset\\embeddable", "\\qtype_questionset\\embeddable\\{$qtype}"] as $class) {
                    if (class_exists($class) && is_subclass_of($class, embeddable_base::class)) {
                        self::$embeddables[$qtype] = new $class($qtype);
                        break;
                    }
                }
            }
        }
        return self::$embeddables;
    }

    /**
     * Get the object for one question type.
     *
     * @param string $qtype the name of the question type.
     * @return embeddable_base|null the object, or null if this is a standard Cloze type, or cannot be embedded.
     */
    public static function get(string $qtype): ?embeddable_base {
        return self::get_all()[$qtype] ?? null;
    }

    /**
     * Get all the codes, and which question type they belong to.
     *
     * @return string[] code => name of the question type. If two question types use the same code, the first one gets it.
     */
    public static function get_codes(): array {
        $codes = [];
        foreach (self::get_all() as $qtype => $embeddable) {
            foreach ($embeddable->get_codes() as $code) {
                if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $code) || isset($codes[$code])) {
                    debugging("The code '{$code}' of qtype_{$qtype} is not valid, or is already used.", DEBUG_DEVELOPER);
                    continue;
                }
                $codes[$code] = $qtype;
            }
        }
        return $codes;
    }
}
