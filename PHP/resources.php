<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources</title>
    <link rel="stylesheet" href="../CSS/res.css">
     <script src="../JS/res.js" defer></script>
</head>
<body>
 
<div class="big-card">
 <div class="words">Resources Allocations</div>
     <div class="cards">
       <div class="white-card total">
        <div class="title">All Resources</div>
        <hr class="style1">
       <div class="row">
        <div class="details">Total Resources:</div>
         <div class="num t">1000</div>
        </div>
       <hr class="style2">
          <div class="row">
        <div class="details small">Available: </div>
            <div class="num">200</div>
         <div class="details small">In Use:</div>
              <div class="num">800</div>
       </div>
       </div>
      
       <div class="white-card divided hosp">

         <div class="title">Hospital Resources</div>
        <hr class="style1">
        <div class="row c">
        <div class="details c">Total Aumbulances:</div>
         <div class="num t c">300</div>
        </div>
        <hr class="style2">
        <div class="row c">
        <div class="details small c">Available: </div>
            <div class="num c">100</div>
       </div>
       <hr class="style2">
        <div class="row c">
         <div class="details small c u">In Use:</div>
        <div class="num c">200</div>
       </div>


      </div>
      <div class="white-card divided police" >
       

         <div class="title">Police Resources</div>
             <hr class="style1">
       <div class="row c">
        <div class="details c">Total Police Units:</div>
         <div class="num t c">300</div>
        </div>
        <hr class="style2">
       <div class="row c">
        <div class="details small c">Available: </div>
            <div class="num c">50</div>
       </div>
       <hr class="style2">
        <div class="row c">
         <div class="details small c u">In Use:</div>
        <div class="num c">250</div>
       </div>


     


      </div>
      <div class="white-card divided Fire-fighter">
            

         <div class="title">Fire-Fighting Resources</div>
          <hr class="style1">
       <div class="row c">
        <div class="details c">Total Fire-Trucks:</div>
         <div class="num t c">400</div>
        </div>
        <hr class="style2">
       <div class="row c">
        <div class="details small c">Available: </div>
            <div class="num c">50</div>
       </div>
       <hr class="style2">
        <div class="row c">
         <div class="details small c u">In Use:</div>
        <div class="num c">350</div>
       </div>
</div>
     <div class="graph">
      
         <img id ="pic" src="images\resources.png" alt ="graph">
     </div>
    
 


          <div class="title2">
              <div class="row k">
                <div class="words k">Allocation Details:</div>
                  <div class="dropdown">
                 <button class="dropbtn" id="time">24h</button>
                   <div class="dropdown-content">
                       <div class="option" id="a" >24h</div>
                       <div class="option" id="b" >7 days</div>
                       <div class="option" id="c" >1 month</div>
                       <div class="option" id="d" >All time</div>
                   </div>
                </div>
         </div>

       <div class="white-card res">

              <div class="col">  
                 <div class="queue ">
                    <div class="rep-ID ">Report-ID</div>
                    <div class="allocated-to">Allocation</div>
                      <div class="units">Units</div>
                 </div>
                  <div class="queue q">
                    <div class="rep-ID q">47</div>
                    <div class="allocated-to q">Ambulance</div>
                      <div class="units q">2</div>
                 </div>
                  <div class="queue q">
                    <div class="rep-ID q">34</div>
                    <div class="allocated-to q">Police unit</div>
                      <div class="units q">1</div>
                 </div>
                 <div class="queue q">
                    <div class="rep-ID q">27</div>
                    <div class="allocated-to q">Fire-fighting</div>
                      <div class="units q">3</div>
                 </div>
                 <div class="queue q">
                    <div class="rep-ID q">23</div>
                    <div class="allocated-to q">Ambulance</div>
                      <div class="units q">3</div>
                 </div>
                 <div class="queue q">
                    <div class="rep-ID q">60</div>
                    <div class="allocated-to q">Police unit</div>
                      <div class="units q">2</div>
                 </div>
             </div>
             </div>
       </div>
</div>
   </div>
</body>
</html>