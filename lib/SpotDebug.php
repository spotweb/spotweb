<?php

use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;

class SpotDebug
{
    const DISABLED = 999999;
    const TRACE = 10;
    const DEBUG = 20;
    const INFO = 30;
    const WARN = 40;
    const ERROR = 50;
    const FATAL = 60;

    private static $_level = self::DISABLED;
    private static $_logDir = __DIR__.'/../logs';
    private static $_debugLogDao = null;

    protected static function spotlevelToMonolevel($lvl)
    {
        switch ($lvl) {
            case self::DISABLED:
            case self::TRACE:
                return Logger::DEBUG;
            case self::DEBUG:
                return Logger::INFO;
            case self::INFO:
                return Logger::NOTICE;
            case self::WARN:
                return Logger::WARNING;
            case self::ERROR:
                return Logger::ERROR;
            case self::FATAL:
                return Logger::CRITICAL;
            default:
                return Logger::NOTICE;
        }
    }

    public static function enable($lvl)
    {
        self::$_level = $lvl;
        if (!is_dir(self::$_logDir)) {
            mkdir(self::$_logDir, 0755);
        }
        self::$_debugLogDao = new Logger('SpotWeb');
        $handler = new RotatingFileHandler(self::$_logDir.'/spotweb.log', 7, self::spotlevelToMonolevel($lvl));
        $handler->getFormatter()->ignoreEmptyContextAndExtra(true);
        self::$_debugLogDao->pushHandler($handler);
    }

    // enable()

    public static function disable()
    {
        self::$_level = self::DISABLED;
    }

    // disable()

    public static function msg($lvl, $msg, $context = [])
    {
        if (!is_null(self::$_debugLogDao)) {
            self::$_debugLogDao->addRecord(self::spotlevelToMonolevel($lvl), $msg, $context);
        }
    }

    // msg

    /*
     * The crash page: the message, and with stacktrace enabled the place, the
     * call path (without arguments, so it stays readable) and a closed full dump.
     */
    public static function renderCrash(Throwable $x, $withTrace)
    {
        $root = dirname(__DIR__).DIRECTORY_SEPARATOR;
        $relative = function ($file) use ($root) {
            return (strpos($file, $root) === 0) ? substr($file, strlen($root)) : $file;
        };

        $title = 'SpotWeb v'.SPOTWEB_VERSION.' on PHP v'.PHP_VERSION.' crashed';
        $place = get_class($x).' in '.$relative($x->getFile()).':'.$x->getLine();
        $trace = [];
        foreach ($x->getTrace() as $i => $frame) {
            $where = isset($frame['file']) ? $relative($frame['file']).':'.$frame['line'] : '[internal]';
            $trace[] = '#'.$i.' '.$where.' '.($frame['class'] ?? '').($frame['type'] ?? '').$frame['function'].'()';
        } // foreach

        // Feeds, JSON and the like get plain text
        $html = true;
        foreach (headers_list() as $header) {
            if ((stripos($header, 'content-type:') === 0) && (stripos($header, 'text/html') === false)) {
                $html = false;
            } // if
        } // foreach

        if (!$html) {
            echo $title.PHP_EOL.$x->getMessage().PHP_EOL;
            if ($withTrace) {
                echo $place.PHP_EOL.implode(PHP_EOL, $trace).PHP_EOL;
            } // if

            return;
        } // if

        $e = function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };
        // Fixed on top, so it is also seen when the page was half drawn
        echo '<div id="spotwebCrash" style="position:fixed;top:16px;left:50%;z-index:2147483647;box-sizing:border-box;width:min(1000px,calc(100vw - 32px));max-height:calc(100vh - 32px);overflow:auto;transform:translateX(-50%);padding:16px 20px;border:1px solid #FCA5A5;border-radius:8px;background:#FEF2F2;color:#111;font:14px/1.5 system-ui,sans-serif;text-align:left;box-shadow:0 8px 24px rgba(0,0,0,.2);">';
        echo '<div style="margin:0 0 6px;color:#B91C1C;font-size:17px;font-weight:700;">'.$e($x->getMessage()).'</div>';
        echo '<div style="color:#555;font-size:12px;">'.$e($title).'</div>';
        if ($withTrace) {
            echo '<div style="margin:12px 0 6px;font:13px/1.4 ui-monospace,Consolas,monospace;">'.$e($place).'</div>';
            echo '<pre style="margin:0;padding:10px 12px;overflow:auto;border-radius:6px;background:#FFF;font:12px/1.5 ui-monospace,Consolas,monospace;white-space:pre;">'.$e(implode(PHP_EOL, $trace)).'</pre>';

            // Everything, arguments included; closed, as it is long (the setting warns it may be sensitive)
            // Taken in chunks and cut at 1 MB: big objects in the call path could exhaust the memory
            $dump = '';
            $limit = 1048576;
            ob_start(function ($chunk) use (&$dump, $limit) {
                if (strlen($dump) < $limit) {
                    $dump .= substr($chunk, 0, $limit - strlen($dump));
                }

                return '';
            }, 65536);
            var_dump($x);
            ob_end_clean();
            if (strlen($dump) >= $limit) {
                $dump .= PHP_EOL.'… (cut off at 1 MB)';
            }
            echo '<details style="margin-top:10px;"><summary style="cursor:pointer;font-size:13px;">Full exception dump</summary>';
            echo '<pre style="margin:6px 0 0;padding:10px 12px;max-height:50vh;overflow:auto;border-radius:6px;background:#FFF;font:12px/1.5 ui-monospace,Consolas,monospace;white-space:pre;">'.$e($dump).'</pre></details>';
        } // if
        echo '</div>';
    }

    // renderCrash
} // class SpotDebug
