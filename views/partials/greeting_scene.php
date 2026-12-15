<?php /** Decoration of the customer's greeting card: from the middle of the card a car drives off to the right along a road, puffing exhaust smoke. Motion stops when the device asks for reduced motion. */ ?>
<div class="greet-scene" aria-hidden="true">
  <svg class="gs-sky" viewBox="0 0 120 50" width="120" height="50" focusable="false">
    <g class="gs-cloud"><ellipse cx="22" cy="24" rx="20" ry="8"/><ellipse cx="36" cy="18" rx="13" ry="9"/><ellipse cx="49" cy="25" rx="15" ry="7"/></g>
    <circle class="gs-sun" cx="98" cy="20" r="14"/>
  </svg>
  <div class="gs-road"><span class="gs-lane"></span></div>
  <div class="gs-car">
    <span class="gs-smoke"><i></i><i></i><i></i><i></i></span>
    <svg viewBox="0 72 160 66" width="128" height="53" focusable="false">
      <g class="gs-bounce">
        <rect class="gs-pipe" x="0" y="118" width="9" height="4" rx="1.5"/>
        <path class="gs-body" d="M6 112c0-8 6-12 14-13l14-2 14-16c4-4 8-5 13-5h30c6 0 10 2 14 6l12 14 13 2c8 1 12 6 12 12v10c0 3-2 5-5 5H11c-3 0-5-2-5-5z"/>
        <path class="gs-window" d="M40 98l11-12c3-3 5-4 9-4h12v16zM78 98V82h12c4 0 6 1 9 4l10 12z"/>
        <rect class="gs-light" x="146" y="108" width="7" height="5" rx="2"/>
      </g>
      <g transform="translate(38 124)"><g class="gs-wheel"><circle r="12"/><circle class="gs-hub" r="5"/><path class="gs-spoke" d="M0-10V10M-10 0H10"/></g></g>
      <g transform="translate(118 124)"><g class="gs-wheel"><circle r="12"/><circle class="gs-hub" r="5"/><path class="gs-spoke" d="M0-10V10M-10 0H10"/></g></g>
    </svg>
  </div>
</div>
