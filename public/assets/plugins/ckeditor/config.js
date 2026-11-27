/**
 * @license Copyright (c) 2003-2023, CKSource Holding sp. z o.o. All rights reserved.
 * For licensing, see https://ckeditor.com/legal/ckeditor-oss-license
 */

CKEDITOR.editorConfig = function( config ) {
	// Define changes to default configuration here. For example:
	// config.language = 'fr';
	// config.uiColor = '#AADC6E';
	// Content is sanitised again on the server (HTMLPurifier), the editor only offers a convenient UI.
	config.allowedContent = true;
	config.extraAllowedContent  = 'iframe[*]';
    config.extraPlugins = 'imageresize';
};
