<?php

if (! function_exists('mb_strimwidth')) {
    function mb_strimwidth(string $string, int $start, int $width, string $trim_marker = '', ?string $encoding = null): string
    {
        if ($width <= 0) {
            return '';
        }
        $slice = mb_substr($string, $start, $width, $encoding ?? 'UTF-8');
        if (mb_strlen($string, $encoding ?? 'UTF-8') <= $start + $width) {
            return $slice;
        }
        $markerLen = mb_strlen($trim_marker, $encoding ?? 'UTF-8');
        $keep = max(0, $width - $markerLen);

        return mb_substr($string, $start, $keep, $encoding ?? 'UTF-8').$trim_marker;
    }
}

if (! class_exists('DOMNode', false)) {
    class DOMNode
    {
        public string $nodeName = '';
        public ?string $nodeValue = null;
        public DOMNodeList $childNodes;
        public ?DOMNode $parentNode = null;
        public ?DOMNode $previousSibling = null;
        public ?DOMNode $nextSibling = null;
        public ?DOMDocument $ownerDocument = null;

        public function __construct(string $nodeName = '', ?string $nodeValue = null)
        {
            $this->nodeName = $nodeName;
            $this->nodeValue = $nodeValue;
            $this->childNodes = new DOMNodeList([]);
        }

        public function appendChild(DOMNode $child): DOMNode
        {
            $items = $this->childNodes->all();
            $prev = count($items) > 0 ? $items[count($items) - 1] : null;
            if ($prev !== null) {
                $prev->nextSibling = $child;
                $child->previousSibling = $prev;
            }
            $child->parentNode = $this;
            $child->ownerDocument = $this instanceof DOMDocument ? $this : $this->ownerDocument;
            $items[] = $child;
            $this->childNodes = new DOMNodeList($items);

            return $child;
        }
    }

    class DOMText extends DOMNode
    {
        public function __construct(string $text = '')
        {
            parent::__construct('#text', $text);
        }
    }

    class DOMComment extends DOMNode
    {
        public function __construct(string $comment = '')
        {
            parent::__construct('#comment', $comment);
        }
    }

    class DOMElement extends DOMNode
    {
        /** @var array<string, string> */
        private array $attributesMap = [];

        /** @param array<string, string> $attributes */
        public function __construct(string $tagName, array $attributes = [])
        {
            parent::__construct(strtolower($tagName), null);
            $this->attributesMap = $attributes;
        }

        public function getAttribute(string $name): string
        {
            return $this->attributesMap[strtolower($name)] ?? '';
        }

        public function hasAttribute(string $name): bool
        {
            return array_key_exists(strtolower($name), $this->attributesMap);
        }

        /** @return array<string, string> */
        public function getAttributesMap(): array
        {
            return $this->attributesMap;
        }
    }

    /**
     * @implements IteratorAggregate<int, DOMNode>
     */
    class DOMNodeList implements IteratorAggregate, Countable
    {
        /** @var list<DOMNode> */
        private array $items;

        /** @param list<DOMNode> $items */
        public function __construct(array $items = [])
        {
            $this->items = array_values($items);
        }

        public function item(int $index): ?DOMNode
        {
            return $this->items[$index] ?? null;
        }

        public function count(): int
        {
            return count($this->items);
        }

        /** @return list<DOMNode> */
        public function all(): array
        {
            return $this->items;
        }

        public function getIterator(): Traversable
        {
            return new ArrayIterator($this->items);
        }

        public function __get(string $name): mixed
        {
            if ($name === 'length') {
                return count($this->items);
            }

            return null;
        }
    }

    class DOMDocument extends DOMNode
    {
        public function __construct()
        {
            parent::__construct('#document', null);
            $this->ownerDocument = $this;
        }

        public function loadHTML(string $source, int $options = 0): bool
        {
            $this->childNodes = new DOMNodeList([]);

            // Strip XML declaration and DOCTYPE wrapper emitted by Termwind
            $cleaned = preg_replace('/^\s*<\?xml[^>]*\?>\s*/i', '', $source) ?? $source;
            $cleaned = preg_replace('/^\s*<!DOCTYPE[^>]*>\s*/i', '', $cleaned) ?? $cleaned;

            $tokens = preg_split('/(<!--.*?-->|<\/?[a-zA-Z0-9:-]+(?:\s+[^>]*)?>)/s', $cleaned, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
            if ($tokens === false) {
                return false;
            }

            $voidTags = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'];
            $stack = [$this];

            foreach ($tokens as $token) {
                $currentParent = $stack[count($stack) - 1];

                if (str_starts_with($token, '<!--') && str_ends_with($token, '-->')) {
                    $comment = new DOMComment(substr($token, 4, -3));
                    $currentParent->appendChild($comment);
                    continue;
                }

                if (preg_match('/^<\/([a-zA-Z0-9:-]+)\s*>$/', $token, $closeMatch)) {
                    $closingTag = strtolower($closeMatch[1]);
                    for ($i = count($stack) - 1; $i >= 1; $i--) {
                        if ($stack[$i]->nodeName === $closingTag) {
                            array_splice($stack, $i);
                            break;
                        }
                    }
                    continue;
                }

                if (preg_match('/^<([a-zA-Z0-9:-]+)((?:\s+[^>]*)?)\/?>$/s', $token, $openMatch)) {
                    $tagName = strtolower($openMatch[1]);
                    $attrString = $openMatch[2] ?? '';
                    $selfClosing = str_ends_with(rtrim($token), '/>') || in_array($tagName, $voidTags, true);
                    $attrs = $this->parseAttributes($attrString);

                    $element = new DOMElement($tagName, $attrs);
                    $currentParent->appendChild($element);
                    if (! $selfClosing) {
                        $stack[] = $element;
                    }
                    continue;
                }

                $text = html_entity_decode($token, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (($options & LIBXML_NOBLANKS) && trim($text) === '' && $text !== ' ') {
                    continue;
                }
                $currentParent->appendChild(new DOMText($text));
            }

            return true;
        }

        public function getElementsByTagName(string $qualifiedName): DOMNodeList
        {
            $target = strtolower($qualifiedName);
            $results = [];
            $this->collectByTagName($this, $target, $results);

            return new DOMNodeList($results);
        }

        public function saveXML(?DOMNode $node = null): string|false
        {
            $target = $node ?? $this;

            return $this->serializeNode($target);
        }

        /** @param list<DOMNode> $results */
        private function collectByTagName(DOMNode $root, string $target, array &$results): void
        {
            foreach ($root->childNodes as $child) {
                if ($child instanceof DOMElement && ($target === '*' || $child->nodeName === $target)) {
                    $results[] = $child;
                }
                $this->collectByTagName($child, $target, $results);
            }
        }

        /** @return array<string, string> */
        private function parseAttributes(string $attrString): array
        {
            $attrs = [];
            if (trim($attrString) === '') {
                return $attrs;
            }

            if (preg_match_all('/([a-zA-Z0-9_:-]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/', $attrString, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $name = strtolower($m[1]);
                    $value = $m[2] ?? $m[3] ?? $m[4] ?? '';
                    $attrs[$name] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
            }

            return $attrs;
        }

        private function serializeNode(DOMNode $node): string
        {
            if ($node instanceof DOMText) {
                return htmlspecialchars($node->nodeValue ?? '', ENT_XML1 | ENT_COMPAT, 'UTF-8');
            }
            if ($node instanceof DOMComment) {
                return '<!--'.($node->nodeValue ?? '').'-->';
            }
            if ($node instanceof DOMElement) {
                $attrStr = '';
                foreach ($node->getAttributesMap() as $k => $v) {
                    $attrStr .= sprintf(' %s="%s"', $k, htmlspecialchars($v, ENT_XML1 | ENT_COMPAT, 'UTF-8'));
                }
                $inner = '';
                foreach ($node->childNodes as $child) {
                    $inner .= $this->serializeNode($child);
                }

                return sprintf('<%s%s>%s</%s>', $node->nodeName, $attrStr, $inner, $node->nodeName);
            }

            $out = '';
            foreach ($node->childNodes as $child) {
                $out .= $this->serializeNode($child);
            }

            return $out;
        }
    }
}
