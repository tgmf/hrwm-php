<?php
/**
 * /processing/scenarios/allowMedia.php
 *
 * Lets an account use a media_library file: without it the account's scenario with this file can't be published.
 * Call it only for a file or a link that the account has just sent itself.
 */
function allowMedia(Data $objData, int $id_media, int $id_account): void
{
	$objData->Query(
		'INSERT IGNORE INTO media_accounts (id_media, id_account) VALUES (:id_media, :id_account)',
		['id_media' => $id_media, 'id_account' => $id_account], 0, 0
	);
}
