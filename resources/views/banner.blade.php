<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Banner</title>
<style>
    /* General body and container */
    body {
        margin: 0;
        padding: 0;
        width: 1600px;
        height: 900px;
        background: linear-gradient(to bottom, {{ $banner_bg_color }}, #00000020);
        font-family: 'Arial', sans-serif;
        position: relative;
        overflow: hidden;
    }

    /* Fade-in animations */
    @keyframes fadeIn {
        from {opacity: 0;}
        to {opacity: 1;}
    }

    @keyframes slideFromLeft {
        from {transform: translateX(-200px); opacity:0;}
        to {transform: translateX(0); opacity:1;}
    }

    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }

    @keyframes glow {
        0% { text-shadow: 0 0 10px #fff;}
        50% { text-shadow: 0 0 20px #ff0, 0 0 30px #ff0;}
        100% { text-shadow: 0 0 10px #fff;}
    }

    /* Logo */
    .logo {
        position: absolute;
        top: 40px;
        left: 40px;
        width: 200px;
        animation: fadeIn 1s ease-in-out;
    }

    /* Product Image */
    .product {
        position: absolute;
        right: 50px;
        top: 150px;
        width: 600px;
        height: 600px;
        object-fit: contain;
        animation: fadeIn 2s ease-in-out;
    }

    /* Company Name sliding from left */
    .company-name {
        position: absolute;
        left: 100px;
        top: 100px;
        font-size: 70px;
        color: {{ $banner_text_color }};
        font-weight: bold;
        animation: slideFromLeft 1s ease-out;
    }

    /* MRP with strikethrough and subtle fade */
    .mrp {
        position: absolute;
        left: 100px;
        top: 200px;
        font-size: 50px;
        color: #ff4444;
        text-decoration: line-through;
        animation: fadeIn 1.5s ease-in-out;
    }

    /* Discount price pulse */
    .discount {
        position: absolute;
        left: 100px;
        top: 280px;
        font-size: 65px;
        color: #00ff00;
        font-weight: bold;
        animation: pulse 1.5s infinite;
    }

    /* Offer text glow animation */
    .offer-text {
        position: absolute;
        bottom: 50px;
        left: 100px;
        font-size: 50px;
        color: #ffffff;
        font-weight: bold;
        animation: glow 2s infinite;
    }

    /* Optional: shadow overlay for depth */
    .overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 1600px;
        height: 900px;
        background: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.2));
        pointer-events: none;
    }
</style>
</head>
<body>
    <div class="overlay"></div>
    <img src="{{ $logo_url }}" class="logo" />
    <img src="{{ $productUrl }}" class="product" />
    <div class="company-name">SAS Health Solutions</div>
    <div class="mrp">MRP: ৳{{ $mrp }}</div>
    <div class="discount">Now: ৳{{ $discountPrice }}</div>
    <div class="offer-text">Limited Offer! Hurry Up!</div>
</body>
</html>