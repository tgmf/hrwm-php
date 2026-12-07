<?php
// classes/SvgSanitizer.php
// Cleans an uploaded SVG so it can be served and inlined into pages. Ids, classes, styles and SMIL animation stay
// (the logo is animated from CSS/JS); scripts, event handlers, foreign content and external links go.
class SvgSanitizer
{
	const SVG_NS = 'http://www.w3.org/2000/svg';
	const XLINK_NS = 'http://www.w3.org/1999/xlink';

	// Clean <svg> markup without the XML prolog, or null when the input is not a usable SVG
	public static function clean($xml)
	{
		// no DTD: entities are how XXE and entity bombs get in
		if (!is_string($xml) || stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
			return null;
		}
		$prev = libxml_use_internal_errors(true);
		$doc = new DOMDocument();
		$ok = $doc->loadXML($xml, LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($prev);
		$root = $ok ? $doc->documentElement : null;
		if (!$root || $root->localName !== 'svg' || $root->namespaceURI !== self::SVG_NS) {
			return null;
		}

		$xpath = new DOMXPath($doc);
		foreach (iterator_to_array($xpath->query('//comment() | //processing-instruction()')) as $node) {
			$node->parentNode->removeChild($node);
		}
		foreach (iterator_to_array($xpath->query('//*')) as $el) {
			if ($el->parentNode === null) {
				continue;	// inside an element removed above
			}
			$name = strtolower($el->localName);
			// only SVG elements (editor metadata, XHTML go); no scripts or embedded documents;
			// no animation that rewrites a link (<set attributeName="href" to="javascript:...">)
			$animatesHref = in_array($name, ['set', 'animate'], true)
				&& preg_match('/(^|:)href$/i', trim($el->getAttribute('attributeName')));
			if ($el->namespaceURI !== self::SVG_NS || $animatesHref
				|| in_array($name, ['script', 'foreignobject', 'iframe', 'embed', 'object', 'handler', 'listener'], true)) {
				$el->parentNode->removeChild($el);
				continue;
			}
			foreach (iterator_to_array($el->attributes) as $attr) {
				$attrName = strtolower($attr->localName);
				$isLink = $attrName === 'href' && ($attr->namespaceURI === null || $attr->namespaceURI === self::XLINK_NS);
				if (strpos($attrName, 'on') === 0
					|| ($isLink && !preg_match('#^\s*(\#|data:image/(png|jpeg|gif|webp);base64,)#i', $attr->value))) {
					$el->removeAttributeNode($attr);
				}
			}
		}
		return $doc->saveXML($root);
	}
}
