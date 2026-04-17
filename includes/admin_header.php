<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetShop | Admin Panel</title>
    
    
    <link href="https://jsdelivr.net" rel="stylesheet">
    

    <link rel="stylesheet" href="https://cloudflare.com">
    
   
    <link href="https://googleapis.com" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }

        
        .sidebar {
            background-color: #212529;
            min-height: 100vh;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
        }

        .sidebar .nav-link {
            color: #adb5bd;
            padding: 12px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,0.1);
            border-radius: 5px;
        }

        .sidebar .nav-link.active {
            background-color: #198754; 
            color: #fff;
            border-radius: 5px;
        }

   
        main {
            margin-left: 16.666667%; 
            width: 83.333333%;
        }

        @media (max-width: 768px) {
            main {
                margin-left: 0;
                width: 100%;
            }
        }

        .card {
            border: none;
            border-radius: 12px;
        }
    </style>
</head>
<body>
