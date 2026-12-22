<?php
/**
 * Read and update the existing INI data format under a file lock.
 */
class iniFile
{
    public $iniFilePath;
    public $iniFileHandle;
    private $original;

    function __construct($iniFilePath)
    {
        $this->iniFilePath = $iniFilePath;
        if ($iniFilePath === null) {
            $this->iniFileHandle = $this->original = array();
            return;
        }
        $handle = @fopen($iniFilePath, 'rb');
        if (!$handle || !flock($handle, LOCK_SH)) {
            if ($handle) {
                fclose($handle);
            }
            throw new RuntimeException($iniFilePath . ' file cannot be opened');
        }
        try {
            $this->iniFileHandle = $this->original = $this->parse(stream_get_contents($handle));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function parse($contents)
    {
        $data = parse_ini_string($contents, true);
        if ($data === false) {
            throw new RuntimeException($this->iniFilePath . ' contains invalid INI data');
        }
        return $data;
    }

    public function addCategory($category_name, array $item = array())
    {
        if (!isset($this->iniFileHandle[$category_name])) {
            $this->iniFileHandle[$category_name] = array();
        }
        foreach ($item as $key => $value) {
            $this->iniFileHandle[$category_name][$key] = $value;
        }
        return $this->save();
    }

    public function addItem($category_name, array $item)
    {
        return $this->addCategory($category_name, $item);
    }

    public function getAll()
    {
        return $this->iniFileHandle;
    }

    public function getCategory($category_name)
    {
        return isset($this->iniFileHandle[$category_name])
            ? $this->iniFileHandle[$category_name] : array();
    }

    public function getItem($category_name, $item_name)
    {
        $category = $this->getCategory($category_name);
        if (is_array($item_name)) {
            $items = array();
            foreach ($item_name as $name) {
                $items[$name] = isset($category[$name]) ? $category[$name] : null;
            }
            return $items;
        }
        return isset($category[$item_name]) ? $category[$item_name] : null;
    }

    public function updItem($category_name, array $item)
    {
        return $this->addCategory($category_name, $item);
    }

    public function delCategory($category_name)
    {
        unset($this->iniFileHandle[$category_name]);
        return $this->save();
    }

    public function delItem($category_name, $item_name)
    {
        unset($this->iniFileHandle[$category_name][$item_name]);
        return $this->save();
    }

    // Merge this object's changes into the latest on-disk version.
    public function save()
    {
        if ($this->iniFilePath === null) {
            $this->original = $this->iniFileHandle;
            return true;
        }
        $handle = @fopen($this->iniFilePath, 'r+b');
        if (!$handle || !flock($handle, LOCK_EX)) {
            if ($handle) {
                fclose($handle);
            }
            throw new RuntimeException($this->iniFilePath . ' file cannot be locked');
        }

        try {
            $before = stream_get_contents($handle);
            $latest = $this->parse($before);
            foreach ($this->original as $section => $items) {
                if (!isset($this->iniFileHandle[$section])) {
                    unset($latest[$section]);
                    continue;
                }
                foreach ($items as $key => $value) {
                    if (!array_key_exists($key, $this->iniFileHandle[$section])) {
                        unset($latest[$section][$key]);
                    }
                }
            }
            foreach ($this->iniFileHandle as $section => $items) {
                if (!isset($latest[$section])) {
                    $latest[$section] = array();
                }
                foreach ($items as $key => $value) {
                    if (!isset($this->original[$section]) || !array_key_exists($key, $this->original[$section])
                        || $this->original[$section][$key] !== $value) {
                        $latest[$section][$key] = $value;
                    }
                }
            }
            $contents = $this->serialize($latest);
            // Validate before truncating the current file.
            $parsed = $this->parse($contents);
            if (!$this->writeContents($handle, $contents)) {
                $this->writeContents($handle, $before);
                throw new RuntimeException($this->iniFilePath . ' could not be saved');
            }
            $this->iniFileHandle = $this->original = $parsed;
            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function serialize(array $data)
    {
        $contents = '';
        foreach ($data as $section => $items) {
            $contents .= '[' . $section . "]\r\n";
            foreach ($items as $key => $value) {
                // Quote values to preserve punctuation and prevent INI interpolation.
                $value = str_replace(array('\\', '"', '$'), array('\\\\', '\\"', '\\$'), (string) $value);
                $contents .= $key . ' = "' . $value . "\"\r\n";
            }
        }
        return $contents;
    }

    private function writeContents($handle, $contents)
    {
        if (!rewind($handle) || !ftruncate($handle, 0)) {
            return false;
        }
        $length = strlen($contents);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($handle, substr($contents, $offset));
            if ($written === false || $written === 0) {
                return false;
            }
            $offset += $written;
        }
        return fflush($handle);
    }
}

