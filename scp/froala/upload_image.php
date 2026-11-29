<?php
 
// Include the editor SDK.
require 'wysiwyg-editor-php-sdk-master/lib/FroalaEditor.php';
 
$options = array(
  'resize' => array(
    'columns' => 1200,	// Width.
    'rows' => 500,		// Height.
	'filter' => 11,		//Imagick::FILTER_CATROM.
	'blur' => 1,
    'bestfit' => true	// Keep aspect ratio.
  )
);

// Store the image.
try {
  $response = FroalaEditor_Image::upload('/scp/froala/uploads/', $options);
  echo stripslashes(json_encode($response));
}
catch (Exception $e) {
  http_response_code(404);
}
 
?>