<?php
session_start();
require_once "config/db.php";

// --- Rendez-vous existants pour FullCalendar
$appointments = $pdo->query("
    SELECT r.id, r.date_rdv, r.heure_rdv, u.first_name, u.last_name, d.specialite
    FROM rendezvous r
    JOIN doctors_info d ON r.medecin_id = d.user_id
    JOIN users u ON u.id = d.user_id
    WHERE d.statut='valide'
")->fetchAll(PDO::FETCH_ASSOC);

$events = [];
foreach ($appointments as $rdv) {
    $events[] = [
        'title' => htmlspecialchars($rdv['first_name'].' '.$rdv['last_name'].' ('.$rdv['specialite'].')'),
        'start' => $rdv['date_rdv'].'T'.$rdv['heure_rdv'],
        'allDay' => false
    ];
}
$events_json = json_encode($events);

// --- Médecins par spécialité
$medecins_data = $pdo->query("
    SELECT u.id, u.first_name, u.last_name, d.specialite, u.country AS pays, u.city AS ville, d.photo
    FROM users u
    JOIN doctors_info d ON u.id = d.user_id
    WHERE d.statut='valide'
")->fetchAll(PDO::FETCH_ASSOC);


$medecins_by_spec = [];
foreach ($medecins_data as $med) {
    $spec = $med['specialite'] ?? 'Autre';
    $medecins_by_spec[$spec][] = [
        'id'    => $med['id'],
        'nom'   => $med['first_name'].' '.$med['last_name'],
        'pays'  => $med['pays'] ?? '-',
        'ville' => $med['ville'] ?? '-',
        'photo' => $med['photo'] ?? 'uploads/default_doctor.png'
    ];
}


// --- Liste des pays
$countries = $pdo->query("SELECT DISTINCT pays FROM villes ORDER BY pays ASC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Prendre Rendez-vous - DocSalam</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css" rel="stylesheet">

<style>
  body {
    padding-top: 50px;
    background-color: #f8f9fa;
    font-family: "Segoe UI", Roboto, Arial, sans-serif;
  }

  #calendar {
    max-width: 1100px;
    margin: 0 auto;
    background: #fff;
    border-radius: 12px;
    padding: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  }

  /* En-tête du calendrier */
  .fc-toolbar-title {
    font-size: 1.5rem !important;
    font-weight: 600;
    color: #0d6efd;
  }

  .fc .fc-button-primary {
    background-color: #0d6efd;
    border: none;
    border-radius: 6px;
    padding: 6px 12px;
    font-size: 0.9rem;
    transition: background 0.2s;
  }
  .fc .fc-button-primary:hover { background-color: #0b5ed7; }

  /* Cases & events */
  .fc-daygrid-day-frame { padding: 4px; border-radius: 6px; transition: background 0.2s; }
  .fc-daygrid-day-frame:hover { background: #14e5fcff; }
  .fc-event { font-size: 0.85rem; border-radius: 6px !important; padding: 3px 6px !important; transition: transform 0.2s; }
  .fc-event:hover { transform: scale(1.05); cursor: pointer; }

  /* ✅ Responsive FullCalendar & Modal */
  .fc .fc-toolbar { gap: .25rem; }
  @media (max-width: 768px) {
    #calendar { padding: 8px; font-size: 0.9rem; }
    .fc .fc-toolbar { flex-wrap: wrap; }
    .fc .fc-button { font-size: 0.75rem; padding: 4px 8px; }
    .fc-toolbar-title { font-size: 1.1rem !important; }
  }
  @media (max-width: 576px) {
    .modal-content { padding: 10px; }
    .modal-body .form-control,
    .modal-body .form-select,
    .modal-body .btn {
      font-size: 0.9rem;
      padding: 6px 10px;
    }
  }
  .fc-daygrid-event {
  border-radius: 6px;
  padding: 2px 4px;
  font-size: 0.8rem;
  font-weight: 500;
}

#calendar {
  width: 100%;
  min-height: 600px;
  background: #fff;
  border-radius: 12px;
  padding: 15px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

</style>
</head>
<body>
<div class="container-fluid">
  <h2 class="text-center mb-4">Choisissez un créneau pour votre rendez-vous</h2>
  <div class="row">
    <!-- Liste des médecins -->
    <div class="col-md-6 mb-4">
      <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0">Médecins disponibles</h5>
        </div>
        <div class="card-body" style="max-height: 600px; overflow-y: auto;">
          <?php foreach($medecins_by_spec as $spec => $meds): ?>
            <h6 class="text-primary mt-3"><?= htmlspecialchars($spec) ?></h6>
            <ul class="list-group mb-3">
              <?php foreach($meds as $m): ?>
                <div class="card mb-2">
  <div class="row g-0">
    <div class="col-3">
      <img src="<?= htmlspecialchars($m['photo']) ?>" class="img-fluid rounded-start" alt="Photo <?= htmlspecialchars($m['nom']) ?>">
    </div>
    <div class="col-9">
      <div class="card-body p-2">
        <h6 class="card-title mb-1"><?= htmlspecialchars($m['nom']) ?></h6>
        <p class="card-text mb-1"><small class="text-muted"><?= htmlspecialchars($spec) ?></small></p>
        <p class="card-text"><small><?= htmlspecialchars($m['ville']) ?>, <?= htmlspecialchars($m['pays']) ?></small></p>
        <a href="doctor_profile.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary">Voir profil</a>
      </div>
    </div>
  </div>
</div>

              <?php endforeach; ?>
            </ul>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Calendrier -->
    <div class="col-md-6">
      <div id="calendar"></div>
    </div>
  </div>
</div>



<!--  Modal responsive -->
<div class="modal fade" id="appointmentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Prendre rendez-vous</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body">
        <div class="progress mb-4">
          <div id="progressBar" class="progress-bar" role="progressbar" style="width:25%">Étape 1/4</div>
        </div>

        <form id="appointmentForm">
          <!-- Étape 1 : choix créneau -->
          <div id="step1">
            <div class="mb-3">
              <label for="modalDate" class="form-label">Date</label>
              <input type="date" class="form-control" id="modalDate" required>
            </div>
            <div class="mb-3">
              <label for="timeSlotSelect" class="form-label">Heure</label>
              <select class="form-select" id="timeSlotSelect" required></select>
            </div>
            <div class="mb-3">
              <label for="specialiteSelect" class="form-label">Spécialité</label>
              <select class="form-select" id="specialiteSelect" required>
                <option value="">-- Sélectionner --</option>
              </select>
            </div>
            <div class="mb-3">
              <label for="medecinSelect" class="form-label">Médecin</label>
              <select class="form-select" id="medecinSelect" required>
                <option value="">-- Sélectionner --</option>
              </select>
            </div>
            <button type="button" class="btn btn-primary w-100" id="btnContinue">Continuer</button>
          </div>

          <!-- Étape 2 : login/register -->
          <div id="step2" style="display:none;">
            <h6 class="mb-3">Vous avez déjà un compte ?</h6>
            <div class="mb-3">
              <button type="button" class="btn btn-outline-primary w-100 mb-2" id="btnShowLogin">Je me connecte</button>
              <button type="button" class="btn btn-outline-success w-100" id="btnShowRegister">Je ne suis pas inscrit</button>
            </div>

            <!-- Formulaire Login -->
            <div id="loginForm" style="display:none; margin-top:15px;">
              <div class="mb-3">
                <label for="loginEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="loginEmail">
              </div>
              <div class="mb-3">
                <label for="loginPassword" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="loginPassword">
              </div>
              <button type="button" class="btn btn-success w-100" id="btnLogin">Se connecter</button>
            </div>

            <!-- Formulaire Register -->
            <div id="registerForm" style="display:none; margin-top:15px;">
              <div class="mb-3">
                <label for="registerName" class="form-label">Nom complet</label>
                <input type="text" class="form-control" id="registerName">
              </div>
              <div class="mb-3">
                <label for="registerGender" class="form-label">Genre</label>
                <select class="form-select" id="registerGender">
                  <option value="">-- Sélectionner --</option>
                  <option value="male">Homme</option>
                  <option value="female">Femme</option>
                </select>
              </div>
              <div class="mb-3">
                <label for="registerPhone" class="form-label">Téléphone</label>
                <input type="tel" class="form-control" id="registerPhone">
              </div>
              <div class="mb-3">
                <label for="registerEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="registerEmail">
              </div>
              <div class="mb-3">
                <label for="registerCountry" class="form-label">Pays</label>
                <select class="form-select" id="registerCountry">
                  <option value="">-- Sélectionner --</option>
                  <?php foreach($countries as $country): ?>
                    <option value="<?= htmlspecialchars($country) ?>"><?= htmlspecialchars($country) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label for="registerCity" class="form-label">Ville</label>
                <select class="form-select" id="registerCity"></select>
              </div>
              <div class="mb-3">
                <label for="registerPassword" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="registerPassword">
              </div>
              <button type="button" class="btn btn-primary w-100" id="btnRegister">Créer un compte</button>
            </div>
          </div>

          <!-- Étape 3 : paiement -->
          <div id="step3" style="display:none;">
            <h6 class="mb-3">Sélectionnez votre moyen de paiement</h6>
            <div class="mb-3">
              <select class="form-select" id="paymentMethod" required>
                <option value="">-- Choisir --</option>
                <option value="visa">Carte Visa</option>
                <option value="orange">Orange Money</option>
                <option value="mtn">MTN Mobile Money</option>
              </select>
            </div>
            <div id="paymentDetails"></div>
            <button type="button" class="btn btn-primary w-100 mt-3" id="btnPay">Procéder au paiement</button>
          </div>

          <!-- Étape 4 : confirmation -->
          <div id="step4" style="display:none;">
            <p class="text-success"> Paiement validé. Vous pouvez maintenant confirmer votre rendez-vous.</p>
            <button type="submit" class="btn btn-success w-100">Confirmer le rendez-vous</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script>
const events = <?= $events_json ?>;
const medecins_by_spec = <?= json_encode($medecins_by_spec) ?>;
let isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
let pendingAppointment = null;
let currentUser = <?= isset($_SESSION['user_id']) ? json_encode(['id'=>$_SESSION['user_id'],'first_name'=>$_SESSION['first_name'],'last_name'=>$_SESSION['last_name']]) : 'null' ?>;

document.addEventListener('DOMContentLoaded', function(){
  const calendarEl = document.getElementById('calendar');

  // Couleurs par spécialité
  const specColors = {
    "Cardiologie": "#dc3545",
    "Pédiatrie": "#28a745",
    "Dermatologie": "#17a2b8",
    "Gynécologie": "#ff9800",
    "Autre": "#b509c4ff"
  };

  //  vue selon largeur + switch auto au resize
  function computeView(){ return window.innerWidth < 768 ? 'timeGridDay' : 'dayGridMonth'; }
  let currentView = computeView();

  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: currentView,
    locale: 'fr',
    selectable: true,
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
    },
    events: events.map(e => ({
      ...e,
      backgroundColor: Object.keys(specColors).find(spec => e.title.includes(spec))
                        ? specColors[Object.keys(specColors).find(spec => e.title.includes(spec))]
                        : "#0d6efd",
      borderColor: "transparent"
    })),
    dateClick: function(info){
      document.getElementById('modalDate').value = info.dateStr;
      fillTimeSlots(info.dateStr);
      fillSpecialites();
      new bootstrap.Modal(document.getElementById('appointmentModal')).show();
    }
  });

  calendar.render();

  //  Change de vue si on redimensionne
  window.addEventListener('resize', () => {
    const v = computeView();
    if (v !== currentView) { calendar.changeView(v); currentView = v; }
  });

  // ------- Étape 1 helpers -------
  function fillTimeSlots(date){
    const select = document.getElementById('timeSlotSelect');
    select.innerHTML = '';
    for(let h=9; h<17; h++){
      ['00','30'].forEach(min=>{
        const t = h.toString().padStart(2,'0')+':'+min;
        const opt = document.createElement('option');
        opt.value = t; opt.textContent = t;
        if(events.some(e=>e.start === date+'T'+t)) opt.disabled = true;
        select.appendChild(opt);
      });
    }
  }
  function fillSpecialites(){
    const select = document.getElementById('specialiteSelect');
    select.innerHTML = '<option value="">-- Sélectionner --</option>';
    Object.keys(medecins_by_spec).forEach(spec=>{
      const opt = document.createElement('option');
      opt.value = spec; opt.textContent = spec;
      select.appendChild(opt);
    });
  }
  document.getElementById('specialiteSelect').addEventListener('change', function(){
    const medSelect = document.getElementById('medecinSelect');
    medSelect.innerHTML = '<option value="">-- Sélectionner --</option>';
    if(medecins_by_spec[this.value]){
      medecins_by_spec[this.value].forEach(d=>{
        const opt = document.createElement('option');
        opt.value = d.id; opt.textContent = d.nom+' ('+d.ville+', '+d.pays+')';
        medSelect.appendChild(opt);
      });
    }
  });

  // Étape 1 -> Étape 2
  document.getElementById('btnContinue').addEventListener('click', function(){
    pendingAppointment = {
      date_rdv: document.getElementById('modalDate').value,
      heure_rdv: document.getElementById('timeSlotSelect').value,
      specialite: document.getElementById('specialiteSelect').value,
      medecin_id: document.getElementById('medecinSelect').value
    };
    if(!pendingAppointment.date_rdv || !pendingAppointment.heure_rdv || !pendingAppointment.specialite || !pendingAppointment.medecin_id)
      return alert('Veuillez remplir tous les champs');
    document.getElementById('step1').style.display='none';
    document.getElementById('step2').style.display='block';
    updateProgress(2);
  });

  // Étape 2 -> Login/Register
  document.getElementById('btnShowLogin').onclick=()=>{document.getElementById('loginForm').style.display='block';document.getElementById('registerForm').style.display='none';};
  document.getElementById('btnShowRegister').onclick=()=>{document.getElementById('loginForm').style.display='none';document.getElementById('registerForm').style.display='block';};

  // Login AJAX
  document.getElementById('btnLogin').onclick=function(){
    fetch('ajax_login.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({email:loginEmail.value,password:loginPassword.value})
    }).then(r=>r.json()).then(res=>{
      if(res.success){isLoggedIn=true;currentUser=res.user;showStep3();} else alert(res.message);
    });
  };

  // Register AJAX
  document.getElementById('btnRegister').onclick=function(){
    const name=registerName.value.trim();
    if(!name||!registerEmail.value||!registerPassword.value||!registerPhone.value||!registerCountry.value||!registerCity.value||!registerGender.value)
      return alert('Veuillez remplir tous les champs');
    fetch('ajax_register.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({
        name,
        email:registerEmail.value,
        password:registerPassword.value,
        phone:registerPhone.value,
        country:registerCountry.value,
        city:registerCity.value,
        gender:registerGender.value
      })
    }).then(r=>r.json()).then(res=>{
      if(res.success){
        isLoggedIn=true;
        currentUser={first_name:name.split(' ')[0],last_name:name.split(' ')[1]||'-'};
        showStep3();
      } else alert(res.message);
    });
  };

  // Charger villes
  registerCountry.onchange=function(){
    fetch('ajax_get_cities.php?country='+encodeURIComponent(this.value))
      .then(r=>r.json()).then(cities=>{
        registerCity.innerHTML='<option value="">-- Sélectionner --</option>';
        cities.forEach(c=>{
          let o=document.createElement('option');o.value=c;o.textContent=c;registerCity.appendChild(o);
        });
      });
  };

  function showStep3(){
    document.getElementById('step2').style.display='none';
    document.getElementById('step3').style.display='block';
    updateProgress(3);
  }

  // Paiement dynamique
  document.getElementById('paymentMethod').addEventListener('change', function(){
    const details=document.getElementById('paymentDetails');
    details.innerHTML='';
    if(this.value==='visa'){
      details.innerHTML =
        '<div class="mb-3"><label class="form-label">Numéro de carte</label><input class="form-control"></div>'+
        '<div class="mb-3"><label class="form-label">Date expiration</label><input type="month" class="form-control"></div>'+
        '<div class="mb-3"><label class="form-label">CVV</label><input type="text" class="form-control"></div>';
    } else if(this.value==='orange' || this.value==='mtn'){
      details.innerHTML =
        '<div class="mb-3"><label class="form-label">Numéro de téléphone lié au compte</label><input type="tel" class="form-control"></div>';
    }
  });

  // Simulation paiement
  document.getElementById('btnPay').onclick=function(){
    if(!paymentMethod.value) return alert('Choisissez un moyen de paiement');
    alert(' Paiement validé avec '+paymentMethod.value);
    document.getElementById('step3').style.display='none';
    document.getElementById('step4').style.display='block';
    updateProgress(4);
  };

  // Validation finale
  document.getElementById('appointmentForm').onsubmit=function(e){
    e.preventDefault();
    const fd=new FormData();Object.keys(pendingAppointment).forEach(k=>fd.append(k,pendingAppointment[k]));
    fetch('submit_appointment.php',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
      if(res.success){alert('Rendez-vous confirmé !');location.reload();} else alert(res.message);
    });
  };

  function updateProgress(step){
    const bar=document.getElementById('progressBar');
    if(step===1){bar.style.width='25%';bar.textContent='Étape 1/4';}
    else if(step===2){bar.style.width='50%';bar.textContent='Étape 2/4';}
    else if(step===3){bar.style.width='75%';bar.textContent='Étape 3/4';}
    else if(step===4){bar.style.width='100%';bar.textContent='Étape 4/4';}
  }
});
</script>

</html>
