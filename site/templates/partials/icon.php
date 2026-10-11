<?php
// Generic inline SVG icon. Vars: $s, $name (editor|form|ai|calendar|broadcast|chart; anything else -> dot)
$name = isset($name) ? $name : '';
switch ($name) {
	case 'editor':
		$paths = '<rect x="3" y="4" width="7" height="6" rx="1"/><rect x="14" y="14" width="7" height="6" rx="1"/><path d="M10 7h4v10"/>';
		break;
	case 'form':
		$paths = '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>';
		break;
	case 'ai':
		$paths = '<path d="M12 3l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/><path d="M19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/>';
		break;
	case 'calendar':
		$paths = '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>';
		break;
	case 'broadcast':
		$paths = '<path d="M4 12v-1a8 8 0 0116 0v1"/><path d="M7 12v-1a5 5 0 0110 0v1"/><circle cx="12" cy="14" r="2"/><path d="M12 16v5"/>';
		break;
	case 'chart':
		$paths = '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-4M12 16V8M16 16v-6"/>';
		break;
	default:
		$paths = '<circle cx="12" cy="12" r="4"/>';
}
?>
<svg class="icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $paths ?></svg>
