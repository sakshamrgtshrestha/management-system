<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(document).ready(function() {
            alert("Document is ready!");
            $("button").click(function() {
                $("#para").html("Loading data...");
            });
            $.ajax({
                url: 'getdata.php',
                type: 'GET',
                success: function(data) {
                    $("#para").html(data);
                },
                error: function() {
                    $("#para").html("Error loading data.");
                }
            });
        });
    </script>
</head>
<body>
    <button>Load Data</button>
    <p id="para"></p>
</body>
</html>