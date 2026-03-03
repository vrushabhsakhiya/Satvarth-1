<?php
// AdSense Content Update Script (Fixed)
$db_path = __DIR__ . '/admin/database.sqlite';
if (!file_exists($db_path)) {
    die("Database not found.");
}

try {
    $pdo = new PDO("sqlite:" . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $privacy_policy = '
    <h3>Privacy Policy</h3>
    <p>Last updated: ' . date("F d, Y") . '</p>
    <p>At Satvarth, accessible from satvarth.com, one of our main priorities is the privacy of our visitors. This Privacy Policy document contains types of information that is collected and recorded by Satvarth and how we use it. If you have any additional questions or require more information about our Privacy Policy, do not hesitate to contact us at <strong>contact@satvarth.com</strong>.</p>
    
    <h4>1. Log Files</h4>
    <p>Satvarth follows a standard procedure of using log files. These files log visitors when they visit websites. All hosting companies do this as a part of hosting services\' analytics. The information collected by log files includes internet protocol (IP) addresses, browser type, Internet Service Provider (ISP), date and time stamp, referring/exit pages, and possibly the number of clicks. These are not linked to any information that is personally identifiable. The purpose of the information is for analyzing trends, administering the site, tracking users\' movement on the website, and gathering demographic information.</p>
    
    <h4>2. Cookies and Web Beacons</h4>
    <p>Like any other website, Satvarth uses "cookies". These cookies are used to store information including visitors\' preferences, and the pages on the website that the visitor accessed or visited. The information is used to optimize the users\' experience by customizing our web page content based on visitors\' browser type and/or other information.</p>
    
    <h4>3. Google DoubleClick DART Cookie</h4>
    <p>Google is one of our third-party vendors. It also uses cookies, known as DART cookies, to serve ads to our site visitors based upon their visit to satvarth.com and other sites on the internet. However, visitors may choose to decline the use of DART cookies by visiting the Google ad and content network Privacy Policy at the following URL – <a href="https://policies.google.com/technologies/ads">https://policies.google.com/technologies/ads</a></p>
    
    <h4>4. Advertising Partners Privacy Policies</h4>
    <p>Third-party ad servers or ad networks use technologies like cookies, JavaScript, or Web Beacons that are used in their respective advertisements and links that appear on Satvarth, which are sent directly to users\' browser. They automatically receive your IP address when this occurs. These technologies are used to measure the effectiveness of their advertising campaigns and/or to personalize the advertising content that you see on websites that you visit.</p>
    <p>Note that Satvarth has no access to or control over these cookies that are used by third-party advertisers.</p>
    
    <h4>5. Third Party Privacy Policies</h4>
    <p>Satvarth\'s Privacy Policy does not apply to other advertisers or websites. Thus, we are advising you to consult the respective Privacy Policies of these third-party ad servers for more detailed information. It may include their practices and instructions about how to opt-out of certain options.</p>
    
    <h4>6. Consent</h4>
    <p>By using our website, you hereby consent to our Privacy Policy and agree to its Terms and Conditions.</p>
    ';

    $terms_and_conditions = '
    <h3>Terms and Conditions</h3>
    <p>Welcome to Satvarth!</p>
    <p>These terms and conditions outline the rules and regulations for the use of Satvarth\'s Website, located at satvarth.com.</p>
    <p>By accessing this website we assume you accept these terms and conditions. Do not continue to use Satvarth if you do not agree to take all of the terms and conditions stated on this page.</p>
    
    <h4>1. Cookies</h4>
    <p>We employ the use of cookies. By accessing Satvarth, you agreed to use cookies in agreement with the Satvarth\'s Privacy Policy.</p>
    
    <h4>2. License</h4>
    <p>Unless otherwise stated, Satvarth and/or its licensors own the intellectual property rights for all material on Satvarth. All intellectual property rights are reserved. You may access this from Satvarth for your own personal use subjected to restrictions set in these terms and conditions.</p>
    
    <p>You must not:</p>
    <ul>
        <li>Republish material from Satvarth</li>
        <li>Sell, rent or sub-license material from Satvarth</li>
        <li>Reproduce, duplicate or copy material from Satvarth</li>
        <li>Redistribute content from Satvarth</li>
    </ul>

    <h4>3. Your Privacy</h4>
    <p>Please read Our Privacy Policy.</p>
    
    <h4>4. Contact Us</h4>
    <p>If you have any questions about our Terms and Conditions, please contact us at <strong>contact@satvarth.com</strong>.</p>
    ';

    $stmt = $pdo->prepare("UPDATE settings SET privacy_policy = ?, terms_and_conditions = ? WHERE id = 1");
    $stmt->execute([$privacy_policy, $terms_and_conditions]);

    // Also update a few more quality metrics
    $pdo->exec("UPDATE settings SET sidebar_description = 'Satvarth is a global research and development hub specializing in high-end web, mobile, and 3D solutions. Our mission is to bridge the gap between imagination and execution through cutting-edge technology.' WHERE id = 1");
    
    // Ensure at least one member is visible in "Our Team" to avoid empty sections
    $pdo->exec("UPDATE users SET show_on_team = 1 WHERE username = 'admin' OR id = 1");

    echo "AdSense Content Updated Successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

