<?php
$payload = '
  <header>
    <h1>' . $translations['terms']['header'] .'</h1>
  </header>
  
  <Main>
    <div class="accordion-item">
      <div class="accordion-header">' . $translations['terms']['general'] . '</div>
      <div class="accordion-content">
        <ul>
          <li>' . $translations['terms']['gs1'] . '</li>
          <li>' . $translations['terms']['gs2'] . '</li>
          <li>' . $translations['terms']['gs3'] . '</li>
          <li>' . $translations['terms']['gs4'] . '</li>
          <li>' . $translations['terms']['gs5'] . '</li>
        </ul>
      </div>
    </div>
  
    <div class="accordion-item">
      <div class="accordion-header">' . $translations['terms']['orders_and_payments'] . '</div>
      <div class="accordion-content">
        <ul>
          <li>' . $translations['terms']['ops1'] . '</li>
          <li>' . $translations['terms']['ops2'] . '</li>
          <li>' . $translations['terms']['ops3'] . '</li>
          <li>' . $translations['terms']['ops4'] . '</li>
          <li>' . $translations['terms']['ops5'] . '</li>
          <li>' . $translations['terms']['ops6'] . '</li>
          <li>' . $translations['terms']['ops7'] . '</li>
         </ul>
      </div>
    </div>
  
    <div class="accordion-item">
      <div class="accordion-header">' . $translations['terms']['delivery_and_receiving'] . '</div>
      <div class="accordion-content">
        <ul>
          <li>' . $translations['terms']['drs1'] . '</li>
          <li>' . $translations['terms']['drs2'] . '</li>
          <ul>
              <li>' . $translations['terms']['drs2sub1'] . '</li>
              <li>' . $translations['terms']['drs2sub2'] . '</li>
              <li>' . $translations['terms']['drs2sub3'] . '</li>
              <li>' . $translations['terms']['drs2sub4'] . '</li>
          </ul>
          <li>' . $translations['terms']['drs3'] . '</li>
        </ul>
      </div>
    </div>
  
    <div class="accordion-item">
      <div class="accordion-header">' . $translations['terms']['returns_and_complaints'] . '</div>
      <div class="accordion-content">
        <ul>
          <li>' . $translations['terms']['rcs1'] . '</li>
          <li>' . $translations['terms']['rcs2'] . '</li>
          <li>' . $translations['terms']['rcs3'] . '</li>        
        </ul>
      </div>
    </div>
  
    <div class="accordion-item">
      <div class="accordion-header">' . $translations['terms']['personal_data_protection'] . '</div>
      <div class="accordion-content">
        <ul>
          <li>' . $translations['terms']['pdps1'] . '</li>
          <li>' . $translations['terms']['pdps2'] . '</li>
          <li>' . $translations['terms']['pdps3'] . '</li>
        </ul>
      </div>
    </div>
  
    <div class="accordion-item">
      <div class="accordion-header">' . $translations['terms']['final_provisions'] . '</div>
      <div class="accordion-content">
        <ul>
          <li>' . $translations['terms']['fps1'] . '</li>
          <li>' . $translations['terms']['fps2'] . '</li>
          <li>' . $translations['terms']['fps3'] . '</li>
        </ul>
      </div>
    </div>
  </Main>';


echo $payload;