jQuery(function ($) {
    const submit = document.getElementById('update_button');
    const text = document.getElementById('update');
    const progress = $('#flash');
    let posting = false;

    $(submit).click(function () {
        if (uploading || posting) return false;
        if (!text.value.trim()) {
            text.focus();
            return false;
        }
        posting = submit.disabled = true;
        progress.text('Отправка…').show();
        $.ajax({
            type: 'POST',
            url: 'message_ajax.php',
            data: {update: text.value, uploads: uploads.value},
            success(html) {
                if (!html.trim()) {
                    progress.text('Сообщение не добавлено. Проверьте, нет ли повтора.');
                    return;
                }
                closeCamera();
                progress.hide();
                $('#content').prepend(html);
                text.value = uploads.value = '';
                text.focus();
                $('#preview, #webcam_preview').empty();
                $('#photoimg').val('');
                $('#imageupload').hide();
            },
            error() {
                progress.text('Не удалось отправить сообщение');
            },
            complete() {
                posting = submit.disabled = false;
            }
        });
        return false;
    });

//Commment Submit

jQuery('.comment_button').live("click",function()
{

var ID = jQuery(this).attr("id");

var comment= jQuery("#ctextarea"+ID).val();
var dataString = {comment: comment, msg_id: ID};

if(jQuery.trim(comment).length==0)
{
alert("Please Enter Comment Text");
}
else
{
jQuery.ajax({
type: "POST",
url: "comment_ajax.php",
data: dataString,
cache: false,
success: function(html){
jQuery("#commentload"+ID).append(html);
jQuery("#ctextarea"+ID).val('');
jQuery("#ctextarea"+ID).focus();
 }
 });
}
return false;
});
// commentopen
jQuery('.commentopen').live("click",function()
{
var ID = jQuery(this).attr("id");
jQuery("#commentbox"+ID).slideToggle('fast');
return false;
});


// delete comment
jQuery('.stcommentdelete').live("click",function()
{
var ID = jQuery(this).attr("id");
var dataString = 'com_id='+ ID;

if(confirm("Sure you want to delete this update? There is NO undo!"))
{

jQuery.ajax({
type: "POST",
url: "delete_comment_ajax.php",
data: dataString,
cache: false,
beforeSend: function(){jQuery("#stcommentbody"+ID).animate({'backgroundColor':'#fb6c6c'},300);},
success: function(html){
// jQuery("#stcommentbody"+ID).slideUp('slow');
jQuery("#stcommentbody"+ID).fadeOut(300,function(){jQuery("#stcommentbody"+ID).remove();});
 }
 });

}
return false;
});


// delete update
jQuery('.stdelete').live("click",function()
{
var ID = jQuery(this).attr("id");
var dataString = 'msg_id='+ ID;

if(confirm("Sure you want to delete this update? There is NO undo!"))
{

jQuery.ajax({
type: "POST",
url: "delete_message_ajax.php",
data: dataString,
cache: false,
beforeSend: function(){ jQuery("#stbody"+ID).animate({'backgroundColor':'#fb6c6c'},300);},
success: function(html){
 //jQuery("#stbody"+ID).slideUp();
 jQuery("#stbody"+ID).fadeOut(300,function(){jQuery("#stbody"+ID).remove();});
 }
 });
}
return false;
});
// View all comments
jQuery(".view_comments").live("click",function()
{
var ID = jQuery(this).attr("id");

jQuery.ajax({
type: "POST",
url: "view_ajax.php",
data: "msg_id="+ ID,
cache: false,
success: function(html){
jQuery("#commentload"+ID).html(html);
}
});
return false;
});
// Load More

jQuery('.more').live("click",function()
{

var ID = jQuery(this).attr("id");
if(ID)
{
jQuery.ajax({
type: "POST",
url: "moreupdates_ajax.php",
data: "lastid="+ ID,
cache: false,
beforeSend: function(){ jQuery("#more"+ID).html('<img src="icons/ajaxloader.gif" />'); },
success: function(html){
jQuery("div#content").append(html);
jQuery("#more"+ID).remove();
}
});
}
else
{
jQuery("#more").html('The End');// no results
}

return false;
});

const panel = document.getElementById('webcam_container');
const video = document.createElement('video');
video.width = 320;
video.height = 240;
video.muted = video.playsInline = true;
document.getElementById('webcam').appendChild(video);
const snap = panel.querySelector('.camclick');
const status = document.getElementById('webcam_status');
const uploads = document.getElementById('uploadvalues');
let generation = 0;
let opened = false;
let uploading = false;

function closeCamera() {
    generation++;
    opened = false;
    snap.disabled = true;
    if (video.srcObject) video.srcObject.getTracks().forEach(track => track.stop());
    video.srcObject = null;
    panel.style.display = 'none';
}

window.addEventListener('pagehide', closeCamera);
document.addEventListener('visibilitychange', () => {
    if (document.hidden && opened) closeCamera();
});

jQuery('#camera').click(function () {
    closeCamera();
    jQuery('#imageupload').slideToggle('fast');
    return false;
});

document.getElementById('webcam_button').onclick = async function (event) {
    event.preventDefault();
    if (panel.style.display === 'block') return closeCamera();
    const current = ++generation;
    opened = true;
    jQuery('#imageupload').hide();
    panel.style.display = 'block';
    status.textContent = 'Разрешите доступ к камере';
    try {
        const stream = await navigator.mediaDevices.getUserMedia({video: {width: 320, height: 240}});
        if (current !== generation) return stream.getTracks().forEach(track => track.stop());
        video.srcObject = stream;
        await video.play();
        if (current !== generation) return;
        status.textContent = '';
        snap.disabled = panel.querySelectorAll('.webcam_preview').length >= 2;
        if (snap.disabled) status.textContent = 'Прикреплено два снимка';
    } catch {
        if (current !== generation) return;
        closeCamera();
        panel.style.display = 'block';
        status.textContent = 'Камера недоступна. Проверьте HTTPS и разрешение браузера.';
    }
};

async function upload(url, body, camera) {
    if (uploading || posting) return;
    uploading = true;
    const target = document.getElementById(camera ? 'webcam_preview' : 'preview');
    const buttons = document.querySelectorAll('.update_button, #photoimg');
    buttons.forEach(button => button.disabled = true);
    try {
        const response = await fetch(url, {method: 'POST', body});
        if (!response.ok) throw new Error();
        let image;
        if (camera) {
            const result = await response.json();
            image = new Image();
            image.src = result.src;
            image.id = result.id;
            image.className = 'webcam_preview';
        } else {
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            image = doc.querySelector('img.preview');
        }
        if (!image || !/^\d+$/.test(image.id)) throw new Error();
        target.prepend(image);
        uploads.value = [image.id, uploads.value].filter(Boolean).join(',');
        if (camera && target.childElementCount >= 2) {
            snap.disabled = true;
            status.textContent = 'Прикреплено два снимка';
        }
    } catch {
        alert('Не удалось загрузить изображение');
    } finally {
        uploading = false;
        buttons.forEach(button => button.disabled = false);
    }
}

snap.onclick = function () {
    if (uploading || posting || video.readyState < 2 || panel.querySelectorAll('.webcam_preview').length >= 2) return;
    const canvas = document.createElement('canvas');
    canvas.width = 320;
    canvas.height = 240;
    canvas.getContext('2d').drawImage(video, 0, 0, 320, 240);
    upload('webcam_image_ajax.php', new URLSearchParams({image: canvas.toDataURL()}), true);
};

document.getElementById('photoimg').onchange = function () {
    if (this.files.length) upload(this.form.action, new FormData(this.form), false);
};
});
