<!DOCTYPE html>
<html lang="ru">
    <head>
        {headers}
        <meta name="turbo-verification" content="ac627ab1ccbdb62ec96e702f07f6425b">
        <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, user-scalable=0">
        <link rel="shortcut icon" href="{THEME}/images/favicon.png" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/vanphonggiang/font-awesome-6.5.1-pro-full@main/css/all.css"/>
        <link rel="preconnect" href="https://fonts.googleapis.com">
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
		<link href="https://fonts.googleapis.com/css2?family=Geologica:wght@200;300;400;600;700&display=swap" rel="stylesheet">
        <link href="{THEME}/css/swiper.min.css" type="text/css" rel="stylesheet" />
        <link href="{THEME}/css/video.css" type="text/css" rel="stylesheet" />
        <link href="{THEME}/css/eassistant.css" type="text/css" rel="stylesheet" />
        <link href="{THEME}/css/engine.css" type="text/css" rel="stylesheet" />
        <link href="{THEME}/css/styles.css" type="text/css" rel="stylesheet" />
        <link href="{THEME}/css/pot.css" type="text/css" rel="stylesheet" />  
	</head>
    <body>
        {AJAX}
        <div class="wrapper">
            {include file="main-header.tpl"} 
            [available=main]{include file="main-page.tpl"}[/available]
            [available=showfull]{info}{content}[/available]
            [not-available=main|cat|lastnews|xfsearch|favorites|tags|newposts|search|showfull]<div class="content container">{info}{content}</div>[/not-available]
            [available=cat|lastnews|xfsearch|favorites|tags|newposts|search]
            <div class="content container">
                [aviable=cat]<h1>{category-title}</h1><p>{category-description}</p>[/aviable]
                [aviable=favorites]<h1>Закладки</h1>[/aviable]
            	[aviable=lastnews]<h1>Новое на сайте</h1>[/aviable]
            	[aviable=xfsearch]<h1>{xfsearch}</h1>[/aviable]
                <div class="e-grid6">{info}{content}</div>
            </div>
            [/available]
            {include file="main-footer.tpl"} 
        </div>

        <script src="{THEME}/js/swiper.min.js"></script>
        <script src="{THEME}/js/libs.js"></script>
        <script async src="https://player.cdnvideohub.com/s2/stable/video-player.umd.js"></script> 
    </body>
</html>