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

/**
 * Library files to help with PDF generation
 *
 * @package   portafoliomauritool_print
 * @copyright 2014 Davo Smith, Synergy Learning
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Checks whether the current export is authorized to embed a stored file from mod_portafoliomauri.
 *
 * @param context_module $context
 * @param stdClass $portafoliomauri
 * @param int $targetuserid
 * @param int $contextid
 * @param string $component
 * @param string $filearea
 * @param int $itemid
 * @return bool
 */
function pdfportafoliomauri_can_access_file(
    context_module $context,
    stdClass $portafoliomauri,
    int $targetuserid,
    int $contextid,
    string $component,
    string $filearea,
    int $itemid
): bool {
    global $DB, $USER;

    if ($contextid !== (int)$context->id || $component !== 'mod_portafoliomauri') {
        return false;
    }

    if ($filearea === 'intro') {
        return $itemid === 0;
    }

    if ($filearea === 'chapter') {
        $chapter = $DB->get_record('portafoliomauri_chapters', array(
            'id' => $itemid,
            'portafoliomauriid' => $portafoliomauri->id,
        ));
        if (!$chapter) {
            return false;
        }
        if ($chapter->userid && (int)$chapter->userid !== $targetuserid) {
            return false;
        }
        if (!empty($chapter->hidden) && !has_capability('mod/portafoliomauri:viewhiddenchapters', $context)) {
            return false;
        }
        return true;
    }

    if ($filearea === 'contribution' || $filearea === 'attachment') {
        $contrib = $DB->get_record('portafoliomauri_contribs', array(
            'id' => $itemid,
            'portafoliomauriid' => $portafoliomauri->id,
        ));
        if (!$contrib) {
            return false;
        }
        if (!empty($contrib->hidden) && (int)$contrib->userid !== (int)$USER->id) {
            return false;
        }
        if ((int)$contrib->userid !== $targetuserid) {
            if (empty($contrib->shared) || empty($portafoliomauri->peersharing)) {
                return false;
            }
        }
        $chapter = $DB->get_record('portafoliomauri_chapters', array(
            'id' => $contrib->chapterid,
            'portafoliomauriid' => $portafoliomauri->id,
        ));
        if (!$chapter) {
            return false;
        }
        if ($chapter->userid && (int)$chapter->userid !== $targetuserid) {
            return false;
        }
        if (!empty($chapter->hidden) && !has_capability('mod/portafoliomauri:viewhiddenchapters', $context)) {
            return false;
        }
        return true;
    }

    return false;
}

/**
 * Resolves a core pix relative path safely inside $CFG->dirroot/pix without path traversal.
 *
 * @param string $relativeimage
 * @return string|null Absolute path to .gif or .png inside pix directory, or null if invalid.
 */
function pdfportafoliomauri_resolve_pix_file(string $relativeimage): ?string {
    global $CFG;

    if ($relativeimage === '' || strpos($relativeimage, "\0") !== false || strpos($relativeimage, '\\') !== false) {
        return null;
    }

    $rawparts = explode('/', trim($relativeimage, '/'));
    $cleanparts = array();
    foreach ($rawparts as $part) {
        if ($part === '' || $part === '.' || $part === '..') {
            return null;
        }
        $cleaned = clean_param($part, PARAM_FILE);
        if ($cleaned === '' || $cleaned !== $part || strpos($cleaned, '..') !== false) {
            return null;
        }
        $cleanparts[] = $cleaned;
    }

    if (empty($cleanparts)) {
        return null;
    }

    $pixbase = realpath($CFG->dirroot . '/pix');
    if ($pixbase === false) {
        return null;
    }

    $candidate = $pixbase . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $cleanparts);
    foreach (array('.gif', '.png') as $ext) {
        $real = realpath($candidate . $ext);
        if ($real !== false && str_starts_with($real, $pixbase . DIRECTORY_SEPARATOR) && is_file($real)) {
            return $real;
        }
    }

    return null;
}

/**
 * Rewrites authorized pluginfile.php and theme/image.php image links into base64 data URIs for TCPDF.
 *
 * @param string $html
 * @param context_module|null $context
 * @param stdClass|null $portafoliomauri
 * @param int $targetuserid
 * @return string
 */
function pdfportafoliomauri_fix_image_links(
    string $html,
    ?context_module $context = null,
    ?stdClass $portafoliomauri = null,
    int $targetuserid = 0
): string {
    global $CFG;

    $html = pdfportafoliomauri_fix_svg_images($html);

    $baseurl = new moodle_url('/pluginfile.php');
    $baseurl = preg_quote($baseurl->out());
    $regex = "|<img[^>]*src=\"({$baseurl}([^\"]*))|";
    if (preg_match_all($regex, $html, $matches)) {
        $fs = get_file_storage();
        foreach ($matches[2] as $index => $params) {
            if (substr($params, 0, 1) == '?') {
                $pos = strpos($params, 'file=');
                if ($pos === false) {
                    continue;
                }
                $params = substr($params, $pos + 5);
            } else {
                if (($pos = strpos($params, '?')) !== false) {
                    $params = substr($params, 0, $pos);
                }
            }
            $params = urldecode($params);
            $params = explode('/', $params);
            array_shift($params); // Remove empty first param.
            $contextid = (int)array_shift($params);
            $component = clean_param((string)array_shift($params), PARAM_COMPONENT);
            $filearea = clean_param((string)array_shift($params), PARAM_AREA);
            $itemidraw = array_shift($params);

            if (empty($params)) {
                $filename = clean_param((string)$itemidraw, PARAM_FILE);
                $itemid = 0;
            } else {
                $itemid = (int)$itemidraw;
                $filename = clean_param((string)array_pop($params), PARAM_FILE);
            }

            if (empty($params)) {
                $filepath = '/';
            } else {
                $cleanfilepathparts = array();
                foreach ($params as $seg) {
                    $segclean = clean_param((string)$seg, PARAM_FILE);
                    if ($segclean !== '' && $segclean !== '.' && $segclean !== '..') {
                        $cleanfilepathparts[] = $segclean;
                    }
                }
                $filepath = empty($cleanfilepathparts) ? '/' : '/' . implode('/', $cleanfilepathparts) . '/';
            }

            $file = null;
            if ($context !== null && $portafoliomauri !== null && $filename !== '' &&
                pdfportafoliomauri_can_access_file($context, $portafoliomauri, $targetuserid, $contextid, $component, $filearea, $itemid)) {
                $file = $fs->get_file($contextid, $component, $filearea, $itemid, $filepath, $filename);
            }

            if (!$file) {
                $content = file_get_contents($CFG->dirroot . '/pix/spacer.gif');
            } else {
                $content = $file->get_content();
            }
            $content = '@' . base64_encode($content);
            $html = str_replace($matches[1][$index], $content, $html);
        }
    }

    return $html;
}

function pdfportafoliomauri_fix_svg_images($html) {
    $baseurl = new moodle_url('/theme/image.php');
    $baseurl = preg_quote($baseurl->out());
    $html = preg_replace_callback("|({$baseurl})([^\"']*)|", function($matches) {
        if (substr($matches[2], 0, 1) == '?') {
            $sep = '&';
            if (strpos($matches[2], '&amp;') !== false) {
                $sep = '&amp;';
            }

            $parts = explode($sep, $matches[2]);
            $params = array();
            foreach ($parts as $part) {
                $keyvalue = explode('=', $part, 2);
                if (count($keyvalue) < 2) {
                    continue;
                }
                $params[$keyvalue[0]] = $keyvalue[1];
            }
            if (isset($params['component']) && $params['component'] == 'core' && isset($params['image'])) {
                $realfile = pdfportafoliomauri_resolve_pix_file(urldecode($params['image']));
                if ($realfile !== null) {
                    return '@' . base64_encode(file_get_contents($realfile));
                }
            }

            if (strpos($matches[2], 'svg=0') !== false) {
                return $matches[0];
            }
            return $matches[1] . $matches[2] . $sep . 'svg=0';
        }

        $parts = explode('/', $matches[2]);
        if (isset($parts[2]) && $parts[2] == 'core') {
            $imageparts = array_slice($parts, 4);
            $realfile = pdfportafoliomauri_resolve_pix_file(implode('/', $imageparts));
            if ($realfile !== null) {
                return '@' . base64_encode(file_get_contents($realfile));
            }
        }

        if (substr($matches[1], 4) == '/_s/') {
            return $matches[0];
        }
        return $matches[1] . '/_s' . $matches[2];
    }, $html);
    return $html;
}