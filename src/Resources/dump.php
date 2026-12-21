<?php

/**
 * Command like Metatag writer for video files.
 */

use Symfony\Component\VarDumper\Caster\ScalarStub;
use Symfony\Component\VarDumper\VarDumper;
use UTM\Bundle\mysql\MysqliDb;
use UTM\Utilities\Debug\Debug;
use UTM\Utm;

if (! function_exists('UtmGetEnv')) {
    function UtmGetEnv()
    {
        if (isset(Utm::$DumpServer) && Utm::$DumpServer === true) {
            return true;
        }

        if (isset($_ENV['VAR_DUMPER_FORMAT']) && $_ENV['VAR_DUMPER_FORMAT'] == 'quiet') {
            return false;
        }
    }
}
if (! function_exists('DumpServerExists')) {
    function DumpServerExists()
    {
        if (getenv() === false) {
            return false;
        }

        $fp = @fsockopen('tcp://127.0.0.1', 9912, $errno, $errstr, 1);
        if ($fp) {
            return true;
        }

        return Utm::$SHOW_HTML_DUMP;
    }
}

if (! function_exists('UtmDump')) {
    /**
     * @author Nicolas Grekas <p@tchwork.com>
     * @author Alexandre Daubois <alex.daubois@gmail.com>
     */
    function UtmDump(mixed ...$vars): mixed
    {
        if (DumpServerExists() == false) {
            return null;
        }

        if (! $vars) {
            VarDumper::dump(new ScalarStub('🐛'));

            return null;
        }

        if (array_key_exists(0, $vars) && count($vars) === 1) {
            VarDumper::dump($vars[0]);
            $k = 0;
        } else {
            foreach ($vars as $k => $v) {
                VarDumper::dump($v, is_int($k) ? 1 + $k : $k);
            }
        }

        if (count($vars) > 1) {
            return $vars;
        }

        return $vars[$k];
    }
}

if (! function_exists('Utmdd')) {
    function Utmdd(mixed ...$vars): mixed
    {
        if (DumpServerExists() == false) {
            exit(1);
        }

        if (! in_array(\PHP_SAPI, ['cli', 'phpdbg', 'embed'], true) && ! headers_sent()) {
            header('HTTP/1.1 500 Internal Server Error');
        }

        if (array_key_exists(0, $vars) && count($vars) === 1) {
            VarDumper::dump($vars[0]);
        } else {
            foreach ($vars as $k => $v) {
                VarDumper::dump($v, is_int($k) ? 1 + $k : $k);
            }
        }

        exit(1);
    }
}

if (! function_exists('utmobj')) {
    function getClassName(&$objArrary, $class)
    {
        echo $class . \PHP_EOL;
        $namepcs = explode('\\', $class);
        $className = end($namepcs);
        if (array_key_exists($className, $objArrary) === true) {
            $className = prev($namepcs) . '\\' . $className;
        }
        return $className;
    }

    /**
     * utmobj
     *
     * @param mixed $object
     * @return void
     */
    function utmobj(mixed ...$object)
    {
        $exit = false;
        if (array_key_exists('exit', $object) === true) {
            $exit = true;
            unset($object['exit']);
        }
        $objArrary = [];
        if (is_array($object)) {
            foreach ($object as $obj) {
                $class = $obj::class;
                $className = getClassName($objArrary, $class);
                $objArrary[$className] = [
                    'name' => $obj::class,
                    'methods' => get_class_methods($obj::class),
                    'variables' => get_class_vars($obj::class),
                    'parent'  => get_parent_class($obj::class)
                    ];
            }
        } else {
            $objArrary['name'] = $object::class;
            $objArrary['methods'] = get_class_methods($object::class);
            $objArrary['variables'] = get_class_vars($object::class);
            $objArrary['parent'] = get_parent_class($object::class);
        }


        if ($exit === true) {
            utmdd($objArrary);
        }
        utmdump($objArrary);
    }
}
if (! function_exists('utmquery')) {
    /**
     * utmquery
     *
     * @param bool $bool
     * @param bool $runOnce
     * @return void
     */
    function utmquery(bool $bool = true, bool $runOnce = null)
    {
        // utmdump(['bool'=>$bool, 'runOnce' => $runOnce]);
        $db = MysqliDb::getInstance();
        if($runOnce !== null){
            $db::$runOnce = $runOnce;
        }
        // utmdump(['bool'=>$db::$showQuery,'runOnce' => $db::$runOnce]);
        $db::$showQuery = $bool;
        // utmdd(['bool'=>$db::$showQuery,'runOnce' => $db::$runOnce]);
    }
}

if (! function_exists('utminfo')) {
    function utminfo(mixed ...$vars)
    {
        Debug::info($vars);
    }
}

if (! function_exists('utmdebug')) {
    function utmdebug(mixed ...$vars)
    {
        Debug::debug($vars);
    }
}

if (! function_exists('utmshutdown')) {
    function utmshutdown($options = ['print' => 'info'])
    {
        foreach ($options as $cmd => $type) {
            if (is_array($type)) {
                foreach ($type as $subcmd) {
                    $method[] = $cmd . '_' . $subcmd;
                }
            } else {
                $method[] = $cmd . '_' . $type;
            }
        }

        foreach ($method as $classMethod) {
            if (str_contains($classMethod, 'info')) {
                call_user_func(["UTM\Utilities\Debug\Debug", $classMethod], Debug::$InfoArray);
            } elseif (str_contains($classMethod, 'debug')) {
                call_user_func(["UTM\Utilities\Debug\Debug", $classMethod], Debug::$DebugArray);
            }
        }
    }
}
