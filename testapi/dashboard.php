<?php
include 'config.php';
if(!isset($_SESSION["UID"])){
    header("Location: index.php");
    exit;
}

$UID = $_SESSION["UID"];

// Ambil characters user
$sql = "
SELECT CharInfox.Name, CharInfox.CID
FROM UserInfo as UserInfox
JOIN CharInfo as CharInfox ON UserInfox.Char1 = CharInfox.CID
WHERE UserInfox.UID = ?

UNION

SELECT CharInfox.Name, CharInfox.CID
FROM UserInfo as UserInfox
JOIN CharInfo as CharInfox ON UserInfox.Char2 = CharInfox.CID
WHERE UserInfox.UID = ?

UNION

SELECT CharInfox.Name, CharInfox.CID
FROM UserInfo as UserInfox
JOIN CharInfo as CharInfox ON UserInfox.Char3 = CharInfox.CID
WHERE UserInfox.UID = ?

UNION

SELECT CharInfox.Name, CharInfox.CID
FROM UserInfo as UserInfox
JOIN CharInfo as CharInfox ON UserInfox.Char4 = CharInfox.CID
WHERE UserInfox.UID = ?

UNION

SELECT CharInfox.Name, CharInfox.CID
FROM UserInfo as UserInfox
JOIN CharInfo as CharInfox ON UserInfox.Char5 = CharInfox.CID
WHERE UserInfox.UID = ?
";

$stmt = odbc_prepare($Get_Game, $sql);
$params = [$UID, $UID, $UID, $UID, $UID];
odbc_execute($stmt, $params);

// Ambil char options
$charOptions = '';
while($data = odbc_fetch_array($stmt)){
    $charOptions .= '<option value="'. $data['CID'] .'">'. htmlspecialchars($data['Name']) .'</option>';
}

// Senarai item
$items = [
    ['id'=>'1','name'=>'Armor','price'=>100],
    ['id'=>'shield001','name'=>'Shield','price'=>150],
];
?>
<h2>Points: <span id="userPoints"><?= $_SESSION["Point"] ?></span></h2>

<h3>Pilih Character</h3>
<select id="charSelect">
    <?= $charOptions ?>
</select>

<h3>Webshop</h3>
<div id="itemList">
<?php foreach($items as $item): ?>
    <div>
        <?= $item['name'] ?> - <?= $item['price'] ?> points
        <button class="buyBtn"
                data-itemid="<?= $item['id'] ?>"
                data-price="<?= $item['price'] ?>"
                data-amount="1">
            Buy
        </button>
    </div>
<?php endforeach; ?>
</div>

<div id="message"></div>
<a href="logout.php">Logout</a>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$('.buyBtn').click(function(){
    let itemID = $(this).data('itemid');
    let price = $(this).data('price');
    let amount = $(this).data('amount');
    let charCID = $('#charSelect').val();

    $.post('buy_item_ajax.php', {
        ItemID: itemID,
        Price: price,
        Amount: amount,
        CharCID: charCID
    }, function(res){
        let response = JSON.parse(res);
        $('#message').text(response.message);
        if(response.success){
            $('#userPoints').text(response.newPoints);
        }
    });
});
</script>
