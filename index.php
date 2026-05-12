<?php include "db.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Supermarket POS System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#f4f6f9; }

.pos-box {
  background:white;
  border-radius:15px;
  padding:15px;
  box-shadow:0 2px 10px rgba(0,0,0,0.1);
}

.total {
  font-size:28px;
  font-weight:bold;
  color:green;
}

#qrBox {
  text-align:center;
  margin-top:15px;
}
</style>
</head>

<body>

<div class="container mt-4">

<h3>🛒 Supermarket POS System</h3>

<div class="row">

<!-- LEFT -->
<div class="col-md-6">
  <div class="pos-box">
    <h5>Products</h5>

    <table class="table">
      <tr><th>Name</th><th>Price</th><th>Action</th></tr>

      <?php
      $res = $conn->query("SELECT * FROM products");
      while($row=$res->fetch_assoc()){
        echo "<tr>
          <td>{$row['name']}</td>
          <td>{$row['price']}</td>
          <td>
            <button class='btn btn-primary btn-sm' onclick='addToCart({$row['id']})'>Add</button>
          </td>
        </tr>";
      }
      ?>
    </table>
  </div>
</div>

<!-- RIGHT -->
<div class="col-md-6">

  <div class="pos-box">

    <h5>Customer Bill</h5>

    <div><b>Card UID:</b> <span id="cardUid">---</span></div>
    <div id="scanStatus" class="mb-2 text-success"></div>

    <div id="userSelectBox" class="mb-2"></div>

    <div class="input-group mb-3">
      <input type="text" id="manualUserCode" class="form-control" placeholder="Enter customer code">
      <button class="btn btn-outline-secondary" type="button" onclick="selectUserByCode()">Load User</button>
    </div>

    <div><b>User Code:</b> <span id="userCode">---</span></div>
    <div><b>Name:</b> <span id="customerName">---</span></div>
    <div><b>Phone:</b> <span id="customerPhone">---</span></div>
    <div><b>Email:</b> <span id="customerEmail">---</span></div>
    <div><b>Address:</b> <span id="customerAddress">---</span></div>
    <div><b>Last Login:</b> <span id="customerLogin">---</span></div>
    <div><b>Last Logout:</b> <span id="customerLogout">---</span></div>

    <hr>
    <h6>Edit Customer Info</h6>
    <div class="mb-2"><input type="text" id="editName" class="form-control" placeholder="Name"></div>
    <div class="mb-2"><input type="text" id="editPhone" class="form-control" placeholder="Phone"></div>
    <div class="mb-2"><input type="email" id="editEmail" class="form-control" placeholder="Email"></div>
    <div class="mb-2"><input type="text" id="editAddress" class="form-control" placeholder="Address"></div>
    <button class="btn btn-primary mb-3" type="button" onclick="saveUserInfo()">Save Customer Info</button>

    <div id="bill"></div>

    <hr>

    <div class="total" id="total">Total: 0</div>

    <button class="btn btn-success w-100 mt-3" onclick="checkout()">
      PAY & GENERATE QR
    </button>

    <div id="qrBox"></div>

  </div>

</div>

</div>
</div>

<!-- ================= JAVASCRIPT (IMPORTANT PLACE) ================= -->
<script>

let currentCardUid = "";
let currentUID = "";
let currentUserId = null;
let manualSelection = false;
let availableUsers = [];
let scanStatusTimer = null;

function resetCustomerDisplay(){
  document.getElementById("cardUid").innerText = "---";
  document.getElementById("userCode").innerText = "---";
  document.getElementById("customerName").innerText = "---";
  document.getElementById("customerPhone").innerText = "---";
  document.getElementById("customerEmail").innerText = "---";
  document.getElementById("customerAddress").innerText = "---";
  document.getElementById("userSelectBox").innerHTML = "";
  currentCardUid = "";
  currentUID = "";
  currentUserId = null;
  manualSelection = false;
  availableUsers = [];
}

function clearSelectedUser(){
  currentUID = "";
  currentUserId = null;
  manualSelection = false;
  document.getElementById("userCode").innerText = "---";
  document.getElementById("customerName").innerText = "---";
  document.getElementById("customerPhone").innerText = "---";
  document.getElementById("customerEmail").innerText = "---";
  document.getElementById("customerAddress").innerText = "---";
  document.getElementById("customerLogin").innerText = "---";
  document.getElementById("customerLogout").innerText = "---";
  document.getElementById("editName").value = "";
  document.getElementById("editPhone").value = "";
  document.getElementById("editEmail").value = "";
  document.getElementById("editAddress").value = "";
}

function buildUserSelect(users){
  if(users.length <= 1){
    document.getElementById("userSelectBox").innerHTML = "";
    return;
  }

  let html = '<div class="mb-2"><label class="form-label"><b>Select User</b></label><select class="form-select" id="userSelect" onchange="onUserSelectChange()">';
  html += '<option value="">Choose user...</option>';
  users.forEach(u => {
    html += `<option value="${u.code}">${u.code} - ${u.name} (${u.phone})</option>`;
  });
  html += '</select></div>';
  document.getElementById("userSelectBox").innerHTML = html;
}

function onUserSelectChange(){
  const code = document.getElementById("userSelect").value;
  if(code){
    const user = availableUsers.find(u => u.code === code);
    if(user){
      setUser(user);
      loadBill();
    }
  }
}

function setUser(user, manual = false){
  const code = user.code || user.uid || "";
  currentUID = code;
  currentUserId = user.id || null;
  manualSelection = manual;
  document.getElementById("userCode").innerText = code;
  document.getElementById("customerName").innerText = user.name || "Unknown";
  document.getElementById("customerPhone").innerText = user.phone || "-";
  document.getElementById("customerEmail").innerText = user.email || "-";
  document.getElementById("customerAddress").innerText = user.address || "-";
  document.getElementById("customerLogin").innerText = user.last_login || "---";
  document.getElementById("customerLogout").innerText = user.last_logout || "---";
  document.getElementById("editName").value = user.name || "";
  document.getElementById("editPhone").value = user.phone || "";
  document.getElementById("editEmail").value = user.email || "";
  document.getElementById("editAddress").value = user.address || "";
}

function setScanStatus(message){
  const el = document.getElementById("scanStatus");
  el.innerText = message;

  if (scanStatusTimer) {
    clearTimeout(scanStatusTimer);
    scanStatusTimer = null;
  }

  if (message) {
    el.style.display = 'block';
    scanStatusTimer = setTimeout(() => {
      el.style.display = 'none';
      el.innerText = '';
      scanStatusTimer = null;
    }, 3000);
  } else {
    el.style.display = 'none';
  }
}

function loadUID(){
  fetch("get_uid.php")
  .then(res => res.json())
  .then(data => {
    if(data.card_uid){
      const prevCardUid = currentCardUid;
      if (currentCardUid !== data.card_uid) {
        currentCardUid = data.card_uid;
        document.getElementById("cardUid").innerText = currentCardUid;
        manualSelection = false;
      }

      availableUsers = data.users || [];
      const selectedCode = data.selected_user ? (data.selected_user.code || data.selected_user.uid) : null;

      if (manualSelection) {
        if (selectedCode && selectedCode !== currentUID) {
          manualSelection = false;
        } else {
          return;
        }
      }

      if (data.selected_user) {
        const newCode = selectedCode;
        const userChanged = newCode && newCode !== currentUID;
        setUser(data.selected_user, false);
        loadBill();
        if (userChanged) {
          setScanStatus('Card scan detected — user updated');
        }
      } else if (availableUsers.length === 1) {
        const newCode = availableUsers[0].code || availableUsers[0].uid;
        const userChanged = newCode && newCode !== currentUID;
        setUser(availableUsers[0], false);
        loadBill();
        if (userChanged) {
          setScanStatus('Card scan detected — user updated');
        }
      } else {
        clearSelectedUser();
        buildUserSelect(availableUsers);
      }
    } else {
      resetCustomerDisplay();
    }
  });
}

function selectUserByCode(){
  const code = document.getElementById("manualUserCode").value.trim();
  if(!code){
    alert("Enter customer code.");
    return;
  }
  fetch("find_user.php?code=" + encodeURIComponent(code))
  .then(res => res.json())
  .then(data => {
    if(data.status === "ok"){
      setUser(data.user);
      loadBill();
    } else {
      alert(data.message || "User not found.");
    }
  });
}

function saveUserInfo(){
  if(!currentUserId){
    alert("Select a customer first.");
    return;
  }

  const name = document.getElementById("editName").value.trim();
  const phone = document.getElementById("editPhone").value.trim();
  const email = document.getElementById("editEmail").value.trim();
  const address = document.getElementById("editAddress").value.trim();

  const formData = new FormData();
  formData.append('id', currentUserId);
  formData.append('name', name);
  formData.append('phone', phone);
  formData.append('email', email);
  formData.append('address', address);

  fetch('edit_user.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if(data.status === 'ok'){
      alert('Customer updated.');
      setUser(data.user);
      loadBill();
    } else {
      alert(data.message || 'Update failed.');
    }
  });
}

/* ================= ADD TO CART ================= */
function addToCart(id){

  if(currentUID === ""){
    alert("Scan RFID first!");
    return;
  }

  fetch("add_cart.php?product_id="+id+"&uid="+currentUID)
  .then(res => res.text())
  .then(() => loadBill());
}

/* ================= LOAD BILL ================= */
function loadBill(){

  if(currentUID === "") return;

  fetch("load_bill.php?uid="+currentUID)
  .then(res => res.json())
  .then(data => {

    document.getElementById("bill").innerHTML = data.html;
    document.getElementById("total").innerText = "Total: " + data.total;

  });
}

/* ================= CHECKOUT ================= */
function checkout(){

  if(currentUID === ""){
    alert("Scan customer first!");
    return;
  }

  fetch("checkout.php?uid="+currentUID)
  .then(res => res.text())
  .then(text => {

    console.log(text);

    let data;
    try {
      data = JSON.parse(text);
    } catch(e){
      alert("Server error: " + text);
      return;
    }

    if(data.status === "success"){

      document.getElementById("qrBox").innerHTML = `
        <h5 style="color:green;">Payment Successful</h5>
        <p>Total: ${data.total}</p>
        <img src="${data.qr}" width="200">
        <p>TXN: ${data.txn_id}</p>
      `;

      loadBill();

    } else if(data.status === "empty"){
      alert("Cart is empty!");
    } else {
      alert("Error: " + data.msg);
    }

  });

}

/* ================= AUTO REFRESH ================= */
loadUID();
setInterval(loadUID, 2000);
setInterval(loadBill, 3000);

</script>

</body>
</html>