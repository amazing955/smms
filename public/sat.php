<?php

function nextSolutechAssistant($message) {
    
    $message = strtolower($message);

    // Hard-coded knowledge about NextSolutech
    $knowledge = [
        "name" => "NextSolutech",
        "description" => "NextSolutech is a technology company that provides smart digital solutions for businesses.",
        "services" => "We provide website development, mobile app development, supermarket management systems, business automation, and AI solutions.",
        "greet" => "Hello, happy to hear from you today am Sasha, nextsolutech AI web assistant."  . "<br><br>" ."How can i help you?",
        "contact" => "You can contact NextSolutech via email at info@nextsolutech.com.",
        "quotation" => "<b> Well, This is the current billing structure range for NextSolutech
        . The given amounts are of a range and are not very accurate depending on the complexity project</b>" . "<br><br>" ."
        <b> STANDARD WEB DEVELOPMENT QUOTATION (UGANDA MARKET)</b>" . "<br>" . "
        " . "<br>" . "
 <b> Basic Business Website (Static)</b>" . "<br>" . "

5–7 pages (Home, About, Services, Contact, etc.) " . "<br>" . "

<b>Includes:</b> " . "<br>" . "

Responsive design (mobile + desktop) " . "<br>" . "

Contact form " . "<br>" . "

Basic SEO setup " . "<br>" . "

WhatsApp integration " . "<br>" . "

 UGX 800,000 – 1,500,000 " . "<br>" . "

<b> 2. Dynamic Website (With Admin Panel) </b>" . "<br>" . "

<b>Includes:</b> " . "<br>" . "

Login system " . "<br>" . "

Dashboard " . "<br>" . "

Database integration (MySQL) " . "<br>" . "

CRUD functionality " . "<br>" . "

Hosting setup " . "<br>" . "

 UGX 1,500,000 – 3,500,000 " . "<br>" . "

<b> 3. E-commerce Website </b>" . "<br>" . "

<b>Includes:</b> " . "<br>" . "

Product management " . "<br>" . "

Cart system " . "<br>" . "

Payment integration (Flutterwave, Pesapal, etc.) " . "<br>" . "

Order tracking " . "<br>" . "

Admin dashboard " . "<br>" . "

 UGX 2,500,000 – 6,000,000 " . "<br>" . "

<b>Custom System (School, Hospital, Supermarket, SACCO, etc.) </b>" . "<br>" . "

School Management System " . "<br>" . "

Hospital Management System " . "<br>" . "

Supermarket POS  " . "<br>" . "

Payroll System  " . "<br>" . "

SACCO System  " . "<br>" . "

Includes: " . "<br>" . "Custom features based on requirements " . "<br>" . "

Authentication system " . "<br>" . "

Role-based access " . "<br>" . "

Reports (PDF/Excel) " . "<br>" . "

Full database design " . "<br>" . "

 UGX 3,500,000 – 12,000,000+ " . "<br>" . "
(depending on complexity)",
        "mission" => "Our mission is to empower businesses through innovative and affordable technology solutions."
    ];

    // Basic keyword matching
    if (strpos($message, "name") !== false) {
        return $knowledge["name"];
    }
    elseif (strpos($message, "service") !== false) {
        return $knowledge["services"];
    }

    //greetings
    elseif (strpos($message, "hi") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "hello") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "how are you") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "goodmorning") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "yoo") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "hi there") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "hey") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "sup") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "wassup") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "good afternoon") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "good day") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "hi") !== false) {
        return $knowledge["greet"];
    }
    elseif (strpos($message, "hi") !== false) {
        return $knowledge["greet"];
    }



    elseif (strpos($message, "contact") !== false) {
        return $knowledge["contact"];
    }
    elseif (strpos($message, "mission") !== false) {
        return $knowledge["mission"];
    }


//prices
        elseif (strpos($message, "quotation") !== false) {
        return $knowledge["quotation"];
    }
        elseif (strpos($message, "price") !== false) {
        return $knowledge["quotation"];
    }
        elseif (strpos($message, "much") !== false) {
        return $knowledge["quotation"];
    }
        elseif (strpos($message, "money") !== false) {
        return $knowledge["quotation"];
    }
        elseif (strpos($message, "dollars") !== false) {
        return $knowledge["quotation"];
    }
        elseif (strpos($message, "amount") !== false) {
        return $knowledge["quotation"];
    }
        elseif (strpos($message, "currency") !== false) {
        return $knowledge["quotation"];
    }
    elseif (strpos($message, "maximum") !== false) {
        return $knowledge["quotation"];
    }
        elseif (strpos($message, "minimum") !== false) {
        return $knowledge["quotation"];
    }
//about
    elseif (strpos($message, "about") !== false) {
        return $knowledge["description"];
    }
    else {
        return "I only provide information about NextSolutech.";
    }
}

// If form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $userMessage = $_POST["message"];
    $response = nextSolutechAssistant($userMessage);
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nextsolutech AI Assistant</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC; /* Off-white/Light Gray */
        }
        .gradient-text {
            background: linear-gradient(to right, #38BDF8, #0F172A); /* Electric Blue to Deep Slate */
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .chat-area {
            height: calc(100vh - 280px); /* Adjust based on header/footer height */
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #38BDF8 #F8FAFC;
        }
        .chat-area::-webkit-scrollbar {
            width: 8px;
        }
        .chat-area::-webkit-scrollbar-track {
            background: #F8FAFC;
        }
        .chat-area::-webkit-scrollbar-thumb {
            background-color: #38BDF8;
            border-radius: 20px;
            border: 2px solid #F8FAFC;
        }
        .user-message {
            background-color: #0F172A; /* Deep Slate */
            color: white;
            border-radius: 1.25rem; /* Rounded */
            padding: 0.75rem 1.25rem;
            max-width: 70%;
            align-self: flex-end;
        }
        .ai-message {
            background-color: #E2E8F0; /* Lighter Gray for AI */
            color: #1F2937; /* Dark text */
            border-radius: 1.25rem; /* Rounded */
            padding: 0.75rem 1.25rem;
            max-width: 70%;
            align-self: flex-start;
        }
        .input-bar {
            background-color: white;
            border: 1px solid #E2E8F0;
            border-radius: 9999px; /* Pill shape */
            padding: 0.5rem 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .card {
            transition: all 0.2s ease-in-out;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            border-color: #38BDF8;
        }

        /* =========================  
   THEME VARIABLES  
========================= */  
  
:root {  
    --bg-color: #ffffff;  
    --text-color: #111827;  
    --card-bg: #f3f4f6;  
    --nav-bg: #e5e7eb;  
    --primary: #2563eb;  
    --secondary: #3b82f6;  
    --accent: #38bdf8;
}  
  

  

  

  
/* =========================  
   PARTICLES  
========================= */  
  
#particles {  
    position: fixed;  
    width: 100%;  
    height: 100%;  
    z-index: -7;  
}  

.typing {  
    border-right: 2px solid var(--primary);  
    white-space: nowrap;  
    overflow: hidden;  
}
    </style>
</head>
<body class="flex flex-col h-screen antialiased text-gray-800">
    
 
<div class="flex-grow flex flex-col p-6 max-w-4xl mx-auto w-full">
<canvas id="particles"></canvas>
        <header class="mb-8 text-center">
            <h1 class="text-5xl font-extrabold mb-2 gradient-text" id="typing">
            </h1>
            <p class="text-xl text-gray-600">How can Nextsolutech assist your workflow today?</p>
        </header>
<canvas id="particles"></canvas>
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <a href="#"><div class="card bg-white p-6 rounded-xl shadow-md border border-gray-200 flex flex-col items-center text-center">
                <i class="fas fa-chart-bar text-3xl text-blue-500 mb-3"></i>
                <h3 class="font-semibold text-lg mb-1">seek quotaion</h3>
                <p class="text-sm text-gray-500">Upload files for instant insights.</p>
            </div></a>
            
           <a href="#"><div class="card bg-white p-6 rounded-xl shadow-md border border-gray-200 flex flex-col items-center text-center">
                <i class="fas fa-pen-alt text-3xl text-blue-500 mb-3"></i>
                <h3 class="font-semibold text-lg mb-1">Services</h3>
                <p class="text-sm text-gray-500">Nextsolutech servies.</p>
            </div></a>

            <a href="#"><div class="card bg-white p-6 rounded-xl shadow-md border border-gray-200 flex flex-col items-center text-center">
                <i class="fas fa-code text-3xl text-blue-500 mb-3"></i>
                <h3 class="font-semibold text-lg mb-1">Sales</h3>
                <p class="text-sm text-gray-500">Softwares for sale.</p>
            </div></a>

            <a href="#"><div class="card bg-white p-6 rounded-xl shadow-md border border-gray-200 flex flex-col items-center text-center">
                <i class="fas fa-lightbulb text-3xl text-blue-500 mb-3"></i>
                <h3 class="font-semibold text-lg mb-1">Projects</h3>
                <p class="text-sm text-gray-500">Map out your next big project.</p>
            </div></a>
        </section>

        <div class="flex flex-col flex-grow bg-white rounded-xl shadow-lg border border-gray-200 p-4 relative mb-4">
            <div class="chat-area flex flex-col space-y-4 p-4 pb-16">
                <div class="ai-message">
                    Hello! I'm your AI assistant. How can I help you be more productive today?
                </div>
                <div class="user-message">
                    <?php if (!empty($response)): ?>
    <h3>Sasha:</h3>
    <p><?php echo $response; ?></p>
<?php endif; ?>
                </div>
                <div class="ai-message" >
                    <?php if (!empty($userMessage)): ?>
    <h3>User:</h3>
    <p><?php echo $userMessage; ?></p>
<?php endif; ?>
            </div>

            <div class="absolute bottom-4 left-4 right-4 input-bar flex items-center">
                
            <button class="flex items-center justify-center text-gray-400 hover:text-blue-500 mr-2">
                    <i class="fas fa-paperclip text-lg"> </i>
                </button>
                <form method="post">
                <input name="message" type="text" placeholder="Type your message here..." required
                       class="flex-grow border-none focus:outline-none focus:ring-0 text-gray-700 placeholder-gray-400 p-2 text-base bg-transparent">
                       
                <button onclick="speakHero()" type="submit" class="flex items-center justify-center bg-blue-500 text-white rounded-full w-10 h-10 hover:bg-blue-600 focus:outline-none ml-2">
                    <i class="fas fa-paper-plane text-lg"></i>
                </button>
              
                </form>
            </div>
        </div>

    </div>
 
<script>  
  
/* =========================  
   THEME TOGGLE  
========================= */  
  
function toggleTheme(){  
    document.body.classList.toggle("dark");  
}  
  
/* =========================  
   TYPING EFFECT  
========================= */  
  
const text = "Welcome, to Sasha AI.";  
let index = 0;  
  
function type(){  
    if(index < text.length){  
        document.getElementById("typing").innerHTML += text.charAt(index);  
        index++;  
        setTimeout(type, 70);  
    }  
}  
type();  

 
  
/* =========================  
   VOICE FUNCTION  
========================= */  
  
function speakHero() {  
  
    // Professional short message  
    var message = "typing";  
  
    const speech = new SpeechSynthesisUtterance(message);  
    speech.lang = "en-US";  
    speech.rate = 1;  
    speech.pitch = 1;  
    speech.volume = 1;  
  
    window.speechSynthesis.cancel(); // stop previous speech  
    window.speechSynthesis.speak(speech);  
}  
  
/* AUTO PLAY ON PAGE LOAD */  
window.addEventListener("load", () => {  
    speakHero();  
});  
  
/* =========================  
   PARTICLES  
========================= */  
  
const canvas = document.getElementById("particles");  
const ctx = canvas.getContext("2d");  
  
canvas.width = window.innerWidth;  
canvas.height = window.innerHeight;  
  
let particlesArray = [];  
  
class Particle {  
    constructor(){  
        this.x = Math.random() * canvas.width;  
        this.y = Math.random() * canvas.height;  
        this.size = Math.random() * 3;  
        this.speedX = Math.random() * 1 - 0.5;  
        this.speedY = Math.random() * 1 - 0.5;  
    }  
    update(){  
        this.x += this.speedX;  
        this.y += this.speedY;  
  
        if(this.x > canvas.width) this.x = 0;  
        if(this.y > canvas.height) this.y = 0;  
    }  
    draw(){  
        ctx.fillStyle = "#38bdf8";  
        ctx.beginPath();  
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);  
        ctx.fill();  
    }  
}  
  
function init(){  
    for(let i=0;i<2000;i++){  
        particlesArray.push(new Particle());  
    }  
}  
init();  
  
function animate(){  
    ctx.clearRect(0,0,canvas.width,canvas.height);  
    particlesArray.forEach(p => {  
        p.update();  
        p.draw();  
    });  
    requestAnimationFrame(animate);  
}  
animate();  
  
</script>

</body>
</html>