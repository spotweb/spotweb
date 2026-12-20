<?php

class SpotTiming
{
    private static $_disabled = true;
    private static $_timings = [];
    private static $_inflight = [];
    private static $_curlevel = 0;
    private static $_useHtml = true;
    private static $_discardExtra = false;

    public static function enable()
    {
        self::$_disabled = false;
    }

    // enable

    public static function disable()
    {
        self::$_disabled = true;

        /* Clear any outstanding timings */
        self::clear();
    }

    //disable

    public static function isEnabled()
    {
        return !self::$_disabled;
    }

    // isEnabled

    public static function clear()
    {
        self::$_inflight = [];
        self::$_timings = [];
    }

    // clear

    public static function start($name)
    {
        if (self::$_disabled) {
            return;
        }

        self::$_curlevel++;
        self::$_inflight[$name] = ['start' => microtime(true)];
    }

    // start

    public static function stop($name, $extra = '')
    {
        if (self::$_disabled) {
            return;
        }

        self::$_inflight[$name]['stop'] = microtime(true);
        if (!self::$_discardExtra) {
            self::$_inflight[$name]['extra'] = $extra;
        } else {
            self::$_inflight[$name]['extra'] = '';
        } // else
        self::$_inflight[$name]['level'] = self::$_curlevel;
        self::$_curlevel--;

        self::$_timings[] = array_merge(self::$_inflight[$name], ['name' => $name]);
        unset(self::$_inflight[$name]);
    }

    // stop

    public static function enableHtml($b)
    {
        self::$_useHtml = $b;
    }

    // setHtml

    public static function disableExtra($b)
    {
        self::$_discardExtra = $b;
    }

    // disableExtra

    private static function doHeader()
    {
        if (self::$_useHtml) {
            // A closed panel in a corner, so it never changes the page's own layout
            $total = 0;
            foreach (self::$_timings as $values) {
                if ($values['name'] == 'total') {
                    $total = $values['stop'] - $values['start'];
                } // if
            } // foreach

            echo '<details id="spotwebTiming" style="position:fixed;right:8px;bottom:8px;z-index:2147483647;max-width:calc(100vw - 16px);margin:0;border:1px solid #9CA3AF;border-radius:6px;background:#FFF;color:#111;font:12px/1.4 ui-monospace,Consolas,monospace;box-shadow:0 4px 16px rgba(0,0,0,.25);">';
            echo '<summary style="padding:4px 10px;cursor:pointer;">Timing: '.self::formatMs($total).' ('.count(self::$_timings).')</summary>';
            echo '<div style="max-height:60vh;overflow:auto;border-top:1px solid #9CA3AF;">';
            echo '<table style="border-collapse:collapse;"><tr style="position:sticky;top:0;background:#F3F4F6;text-align:left;"><th style="padding:2px 8px;">Name</th><th style="padding:2px 8px;text-align:right;">Time</th><th style="padding:2px 8px;">Extra</th></tr>';
        } else {
            echo '+'.str_repeat('-', 157).'+'.PHP_EOL;
            echo '|'.str_pad('Name', 70).' | '.str_pad('Time', 20).' | '.str_pad('Extra', 61).'|'.PHP_EOL;
            echo '|'.str_repeat('-', 157).'|'.PHP_EOL;
        } // else
    }

    // doHeader

    private static function doFooter()
    {
        if (self::$_useHtml) {
            echo '</table></div></details>';
        } else {
            echo '+'.str_repeat('-', 157).'+'.PHP_EOL;
        } // else
    }

    // doFooter

    private static function formatMs($seconds)
    {
        return number_format($seconds * 1000, 2, '.', '').' ms';
    }

    // formatMs

    /*
     * Timing only goes below a full HTML page: not into feeds, JSON, images
     * or anything a page loads by itself, as that would break it
     */
    public static function isHtmlPageRequest()
    {
        if (!self::isHtmlResponse()) {
            return false;
        } // if

        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') == 'xmlhttprequest') {
            return false;
        } // if

        // Browsers say what a request is for; fetch() and XHR send "empty"
        return in_array(strtolower($_SERVER['HTTP_SEC_FETCH_DEST'] ?? 'document'), ['document', 'iframe'], true);
    }

    // isHtmlPageRequest

    public static function isHtmlResponse()
    {
        foreach (headers_list() as $header) {
            if ((stripos($header, 'content-type:') === 0) && (stripos($header, 'text/html') === false)) {
                return false;
            } // if
        } // foreach

        return true;
    }

    // isHtmlResponse

    private static function makeLen($s, $l)
    {
        if (strlen($s) < $l) {
            $s = str_pad($s, $l);
        } else {
            $s = substr($s, 0, $l - 3).'...';
        } // else

        return $s;
    }

    // makeLen

    private static function displayLine($values)
    {
        if (isset($values['start'])) {
            if (self::$_useHtml) {
                try {
                    $extra = serialize($values['extra']);
                } catch (Exception $x) {
                    $extra = '[Unserializable data]';
                } // catch
                if (strlen($extra) > 300) {
                    $extra = substr($extra, 0, 300).'...';
                } // if

                $td = '<td style="padding:1px 8px;border-top:1px solid #E5E7EB;vertical-align:top;';
                echo '<tr>'.$td.'white-space:nowrap;">'.htmlspecialchars(str_pad('', $values['level'], '.').$values['name'], ENT_QUOTES, 'UTF-8').'</td>'
                    .$td.'white-space:nowrap;text-align:right;">'.self::formatMs($values['stop'] - $values['start']).'</td>'
                    .$td.'min-width:300px;max-width:700px;overflow-wrap:anywhere;">'.htmlspecialchars($extra, ENT_QUOTES, 'UTF-8', true).'</td></tr>'.PHP_EOL;
            } else {
                echo '|'.self::makeLen(str_pad('', $values['level'], '.').$values['name'], 70).' | '.self::makeLen($values['stop'] - $values['start'], 20).' | '.self::makeLen(serialize($values['extra']), 61).'|'.PHP_EOL;
            } // else
        }
    }

    // displayLine

    public static function displayCumul()
    {
        if (self::$_disabled) {
            return;
        }

        $processed = [];

        self::doHeader();
        foreach (array_reverse(self::$_timings) as $values) {
            if (!isset($processed[$values['level'].$values['name']])) {
                /*
                 * Create a sum of all actions with the same name
                */
                $totalTime = 0;
                $callCount = 0;
                foreach (self::$_timings as $tmp) {
                    if (($tmp['name'] == $values['name']) && ($tmp['level'] == $values['level'])) {
                        $totalTime += ($tmp['stop'] - $tmp['start']);
                        $callCount++;
                    } // if
                } // foreach

                $values['start'] = 0;
                $values['stop'] = $totalTime;
                $values['extra'] = 'callcount: '.$callCount;

                self::displayLine($values);
            }  // if

            $processed[$values['level'].$values['name']] = true;
        } // foreach

        self::doFooter();
    }

    // displayCumul

    public static function display()
    {
        if (self::$_disabled) {
            return;
        }

        self::doHeader();
        foreach (array_reverse(self::$_timings) as $values) {
            self::displayLine($values);
        } // foreach
        self::doFooter();
    }

    // display()
} // class SpotTiming
