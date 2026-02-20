<?php
http_response_code(403);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Akses Ditolak</title>
  <style>
    body {
      margin: 0;
      height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      background-color: red;
      font-family: Arial, sans-serif;
      color: #721c24;
    }

    .container {
      text-align: center;
      background: #fff;
      padding: 30px 40px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    img {
      width: 120px;
      margin-bottom: 20px;
    }

    h1 {
      font-size: 20px;
      margin: 0;
      text-transform: uppercase;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="container">
    <img src="https://cdn-icons-png.flaticon.com/512/463/463612.png" alt="Warning">
    <h1>ANDA TIDAK DIPERKENANKAN<br>MENGAKSES UJIAN DARI APLIKASI INI</h1>
  </div>
</body>
<script>
//alert(navigator.userAgent);
</script>
</html>
