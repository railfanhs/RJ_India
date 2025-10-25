<?php
if ($_POST) {
    echo "<h3>POST Data Received:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    echo "<h3>FILES Data Received:</h3>";
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";
    
    if (isset($_FILES['media'])) {
        echo "<h3>Media Upload Analysis:</h3>";
        if (is_array($_FILES['media']['name'])) {
            echo "Number of files: " . count($_FILES['media']['name']) . "<br>";
            for ($i = 0; $i < count($_FILES['media']['name']); $i++) {
                echo "File $i:<br>";
                echo "- Name: " . $_FILES['media']['name'][$i] . "<br>";
                echo "- Type: " . $_FILES['media']['type'][$i] . "<br>";
                echo "- Size: " . $_FILES['media']['size'][$i] . "<br>";
                echo "- Error: " . $_FILES['media']['error'][$i] . " (" . 
                     ($_FILES['media']['error'][$i] === UPLOAD_ERR_OK ? 'OK' : 'ERROR') . ")<br>";
                echo "- Temp file: " . $_FILES['media']['tmp_name'][$i] . "<br>";
                echo "- Temp file exists: " . (file_exists($_FILES['media']['tmp_name'][$i]) ? 'Yes' : 'No') . "<br>";
                echo "<br>";
            }
        } else {
            echo "Not an array - single file upload<br>";
        }
    } else {
        echo "No 'media' key in \$_FILES array<br>";
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Upload Test</title>
</head>
<body>
    <h2>Test File Upload</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="test" value="1">
        <input type="file" name="media[]" multiple accept="image/*">
        <br><br>
        <button type="submit">Test Upload</button>
    </form>
</body>
</html>