<?php
session_start();
require_once ('../admin/datos.php');
unset($_SESSION['mensaje']); 
unset($_SESSION['foto']); 
unset($_SESSION['dni']); 

echo "<pre>";
print_r($_FILES);
print_r($_POST);
$id = $_REQUEST['id'];
$dni = $_REQUEST['dni'];



// Assume your form has a file input named 'image_upload'
if (isset($_FILES['imageFile'])) {
    $exif = get_exif_data_from_upload($_FILES['imageFile']);

    if ($exif) {
        // echo "## ✅ EXIF Data Found\n";
        // // Print the Camera Model
        // echo "Camera Model: **" . ($exif['IFD0']['Model'] ?? 'N/A') . "**\n";
        // // Print the Exposure Time
        // echo "Exposure Time: **" . ($exif['EXIF']['ExposureTime'] ?? 'N/A') . "**\n";
        // // For a full inspection:
        // echo "\n### Raw Data\n";
        // //print_r($exif);

        $orientation_code = $exif['Orientation'] ?? ($exif['IFD0']['Orientation'] ?? null);

        if ($orientation_code) {
             $file_entry = $_FILES['imageFile'];
            echo "Orientation Code: **" . $orientation_code . "**\n";
            echo "Description: ";
            // $orientation_code = intval($orientation_code);
            switch (intval($orientation_code)) {
                case 1:
                    $description = 'Default (Top-Left, No Rotation Needed)';
                    break;
                case 2:
                    $description = 'Top-Right (Flipped horizontally)';
                    
                    break;
                case 3:
                    $description = 'Bottom-Right (Rotated 180°)';                 
                    if (rotate_uploaded_image($file_entry, -180)) {
                            echo "## ✅ Rotation Reversed Successfully\n";
                            echo "The image has been rotated 180º to correct the previous rotation.\n";
                        } else {
                            echo "## ❌ Rotation Failed\n";
                            echo "Ensure the GD extension is enabled and the file is a valid JPEG or PNG.\n";
                        }
         
                    break;
                case 4:
                    $description = 'Bottom-Left (Flipped vertically)';

                    if (rotate_uploaded_image($file_entry, 180)) {
                            echo "## ✅ Rotation Reversed Successfully\n";
                            echo "The image has been rotated 180º to correct the previous rotation.\n";

                        } else {
                            echo "## ❌ Rotation Failed\n";
                            echo "Ensure the GD extension is enabled and the file is a valid JPEG or PNG.\n";
                        }
                    break;
                case 5:
                    $description = 'Left-Top (Rotated 90° CW, Flipped vertically)';

                        if (rotate_uploaded_image($file_entry, -90)) {
                            echo "## ✅ Rotation Reversed Successfully\n";
                            echo "The image has been rotated 90° CCW to correct the previous CW rotation.\n";

                        } else {
                            echo "## ❌ Rotation Failed\n";
                            echo "Ensure the GD extension is enabled and the file is a valid JPEG or PNG.\n";
                        }
                    
                    break;
                case 6:
                    $description = 'Rotated 90° CW';

                        if (rotate_uploaded_image($file_entry, -90)) {
                            echo "## ✅ Rotation Reversed Successfully\n";
                            echo "The image has been rotated 90° CCW to correct the previous CW rotation.\n";

                        } else {
                            echo "## ❌ Rotation Failed\n";
                        }
   
                     break;
                case 7:
                        $description = 'Right-Bottom (Rotated 90° CW, Flipped horizontally';

                        if (rotate_uploaded_image($file_entry, -90)) {
                            echo "## ✅ Rotation Reversed Successfully\n";
                            echo "The image has been rotated 90° CCW to correct the previous CW rotation.\n";

                        } else {
                            echo "## ❌ Rotation Failed\n";
                            echo "Ensure the GD extension is enabled and the file is a valid JPEG or PNG.\n";
                        }
          
                        break;
                case 8:
                        $description = 'Left-Bottom (Rotated 90° CCW)';

                            if (rotate_uploaded_image($file_entry, 90)) {
                                echo "## ✅ Rotation Reversed Successfully\n";
                                echo "The image has been rotated 90° CW to correct the previous CCW rotation.\n";

                            } else {
                                echo "## ❌ Rotation Failed\n";
                                echo "Ensure the GD extension is enabled and the file is a valid JPEG or PNG.\n";
                            }
                        break;
            }

            echo "**" . $description . "**\n";

        } else {
            echo "Orientation Code: **N/A**\n";
        }
   

    } else {
        echo "## ❌ Could Not Read EXIF Data\n";
        echo "Either the file is not a supported image (JPEG/TIFF), is not a valid upload, or contains no EXIF data.\n";
    }
}



############ Configuration ##############
$documentRoot           = $_SERVER['DOCUMENT_ROOT'];
$thumb_square_size      = 200; //Thumbnails will be cropped to 200x200 pixels
$square_size            = 1200; //Thumbnails will be cropped to 200x200 pixels
$max_image_size         = 1000; //Maximum image size (height and width)
$thumb_prefix           = "thumb_"; //Normal thumb Prefix
$thumb_destination_folder = $documentRoot . '/fusiogas/admin/img/instaladores/thumbs/'; //upload directory ends with / (slash)
$destination_folder     = $documentRoot . '/fusiogas/admin/img/instaladores/'; //upload directory ends with / (slash)
$jpeg_quality           = 100; //jpeg quality
##########################################
//continue only if $_POST is set and it is a Ajax request//
// Source - https://stackoverflow.com/a/25565295
// Posted by ins0
// Retrieved 2025-11-28, License - CC BY-SA 3.0

// $imageData = file_get_contents($_FILES['imageFile']['tmp_name']); // path to file like /var/tmp/...

// echo "<br>Imagen enviada tamaño: " . strlen($imageData) . " bytes<br>";
// // getExifOrientation($_FILES['imageFile']['tmp_name']);
// // display in view 
// echo "<br>Imagen enviada temporal: ".sprintf('<br><img src="data:image/png;base64,%s" width="90px" /><br>', base64_encode($imageData));

// Source - https://stackoverflow.com/a/15408176
// Posted by Dead Man, modified by community. See post 'Timeline' for change history
// Retrieved 2025-11-28, License - CC BY-SA 4.0


if (isset($_POST) && !empty($_FILES['imageFile']) && $_POST['cargar-foto']) {

    // check $_FILES['imageFile'] not empty
    if (!isset($_FILES['imageFile']) || !is_uploaded_file($_FILES['imageFile']['tmp_name'])) {
        $_SESSION['mensaje'] = 'Image file is Missing!';
        die(); // output error when above checks fail.
    }

    //get uploaded file info before we proceed
    $image_name = $_FILES['imageFile']['name']; //file name
    $image_size = $_FILES['imageFile']['size']; //file size
    $image_temp = $_FILES['imageFile']['tmp_name']; //file temp

    $image_size_info    = getimagesize($image_temp); //gets image size info from valid image file

    if ($image_size_info) {
        $image_width        = $image_size_info[0]; //image width
        $image_height       = $image_size_info[1]; //image height
        $image_type         = $image_size_info['mime']; //image type
    } else {
         $_SESSION['mensaje'] .= "Make sure image file is valid!";
        die();
    }

    //switch statement below checks allowed image type
    //as well as creates new image from given file
    switch ($image_type) {
        case 'image/png':
            // Load PNG
            $image_res = imagecreatefrompng($image_temp);
            // Optionally, for PNGs with transparency, you might want to handle the transparency
            // or fill the background before converting to JPEG.
            // Example:
            if ($image_res) {
                // Create a white background canvas if the image has transparency
                $bg = imagecreatetruecolor($image_width, $image_height);
                $white = imagecolorallocate($bg, 255, 255, 255);
                imagefill($bg, 0, 0, $white);
                imagecopy($bg, $image_res, 0, 0, 0, 0, $image_width, $image_height);
                imagedestroy($image_res); // Free the original resource
                $image_res = $bg; // Use the new resource
            }
            break;
        case 'image/gif':
            $image_res =  imagecreatefromgif($image_temp);
            break;
        case 'image/jpg':
            $image_res = imagecreatefromjpeg($image_temp);
            break;
        case 'image/jpeg':
            $image_res = imagecreatefromjpeg($image_temp);
            break;
        default:
            $image_res = false;
    }
    // echo "<br>" . $image_res . "<br>";
    // echo "<br>" . $image_type . "<br>";

    // The image type we will be saving is 'image/jpeg'
    $new_image_type = 'image/jpeg'; 
    
    echo "<br>" . (is_resource($image_res) ? 'Resource loaded' : 'Resource failed to load') . "<br>";
    echo "<br>Original Type: " . $image_type . "<br>";


    if ($image_res) {
        //Get file extension and name to construct new file name
        $image_info = pathinfo($image_name);
        $image_extension = strtolower($image_info["extension"]); //image extension
        $image_name_only = strtolower($_POST["dni"]); //file name only, no extension

        //create image name ;
        $new_file_name = $image_name_only . '_foto.jpg'; 

        // echo "<br>" . $new_file_name . "<br>";

        //folder path to save resized images and thumbnails
        $thumb_save_folder  = $thumb_destination_folder . $thumb_prefix . $new_file_name;
        $image_save_folder  = $destination_folder . $new_file_name;

        //call normal_resize_image() function to proportionally resize image
         if (crop_image_square_jpeg($image_res, $image_save_folder, $new_image_type, $square_size, $image_width, $image_height, $jpeg_quality)) {

            //call crop_image_square() function to create square thumbnails
            // if (!crop_image_square($image_res, $thumb_save_folder, $image_type, $thumb_square_size, $image_width, $image_height, $jpeg_quality)) {
            //      $_SESSION['mensaje'] = 'Error Creating thumbnail';
            //     die();
            // }
            //thumbnail
            crop_image_square_jpeg($image_res, $thumb_save_folder, $image_type, $thumb_square_size, $image_width, $image_height, $jpeg_quality);

            /* We have succesfully resized and created thumbnail image
            We can now output image to user's browser or store information in the database*/
             //Guarda el dato para mostrar en la vista
             $_SESSION['foto'] = '<img class="img-thumbnail" src="https://industriassaladillo.com.ar/fusiogas/admin/img/instaladores/thumbs/thumb_' . $new_file_name . '" alt="Resized Image">';


            //  $_SESSION['mensaje'] = "<br> guarda nombre de la foto en la base de datos<br>";

        $sql = "UPDATE fusiogas_capacitacion 
                SET foto = '$new_file_name' WHERE dni LIKE '$_POST[dni]' ";

		if ($conn->query($sql) === TRUE) {
		
            $_SESSION['mensaje'] = "<br>Foto registrada en la base de datos.";
            $_SESSION['dni'] = $_REQUEST['dni'];
          	header('Location: promotor_inscripto_ficha.php?dni='. $dni.'&id='.$id);
            exit();
		}else{
            $_SESSION['mensaje'] = "No se pudo registrar la foto en la base de datos.";
			$_SESSION['mensaje'] .= " Error". mysqli_error($conn);
		}

		$conn->close();
            

        } else {
            $_SESSION['mensaje'] =  "Error al guardar la imagen.";
        }
    } else {
         $_SESSION['mensaje'] = "Error! Formato incorrecto.";
    }
}


echo "</pre>";
