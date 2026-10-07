<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace block_eportal_home\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;

/**
 * The portal home: notices and the "My tools" launcher.
 *
 * @package    block_eportal_home
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class home implements renderable, templatable {
    /** @var array tool groups from tool_collector::collect() */
    protected array $groups;

    /** @var string notices HTML, already formatted */
    protected string $noticeshtml;

    /** @var bool whether the UD font stack is used */
    protected bool $udfont;

    /** @var bool whether the "My tools" section applies */
    protected bool $showtools;

    /**
     * Constructor.
     *
     * @param array $groups from tool_collector::collect()
     * @param string $noticeshtml notices already run through format_text()
     * @param bool $udfont use the UD font stack
     * @param bool $showtools whether the "My tools" section applies (false for guests)
     */
    public function __construct(array $groups, string $noticeshtml, bool $udfont, bool $showtools) {
        $this->groups = $groups;
        $this->noticeshtml = $noticeshtml;
        $this->udfont = $udfont;
        $this->showtools = $showtools;
    }

    /**
     * Data for templates/home.mustache.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $groups = [];
        foreach ($this->groups as $group) {
            $tools = [];
            foreach ($group['tools'] as $tool) {
                $tools[] = [
                    'name' => $tool['name'],
                    'url' => $tool['url'],
                    'iconurl' => $tool['iconurl'],
                    'modname' => $tool['modname'],
                    'hasstatus' => $tool['status'] !== null,
                    'taken' => $tool['status'] === 'taken',
                    'coursename' => $tool['coursename'],
                    'showcourse' => str_starts_with($group['key'], 'subject:'),
                ];
            }
            $groups[] = [
                'headingid' => \html_writer::random_id('block-eportal-home-group-'),
                'label' => $group['label'],
                'tools' => $tools,
            ];
        }
        return [
            'udfont' => $this->udfont,
            'hasnotices' => trim(strip_tags($this->noticeshtml, '<img><ruby>')) !== '',
            'notices' => $this->noticeshtml,
            'showtools' => $this->showtools,
            'hasgroups' => !empty($groups),
            'groups' => $groups,
        ];
    }
}
