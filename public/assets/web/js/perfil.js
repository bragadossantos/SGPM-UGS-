/* Página: Perfil — dados pessoais e fotografia (ligados à sessão Laravel). */
UGS.page(function () {
  var $ = function (id) { return document.getElementById(id); };
  var profile = UGS.profile.get();

  function sync() {
    var av = profile.avatar ? '<img src="' + UGS.esc(profile.avatar) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;" />' : null;
    var big = $("profileBigAvatar");
    if (av) big.innerHTML = av; else big.textContent = UGS.initials(profile.name);
    $("profileDisplayName").textContent = profile.name;
    $("profileDisplayEmail").textContent = profile.email;
    $("profileDisplayRole").textContent = profile.role;
    $("profileDisplayDept").textContent = profile.dept;
    $("profName").value = profile.name || "";
    $("profEmail").value = profile.email || "";
    $("profPhone").value = profile.phone || "";
    $("profRole").value = profile.role || "";
    $("profLicense").value = profile.license || "";
    $("profDept").value = profile.dept || "";
  }

  $("profileForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var payload = {
      name: $("profName").value.trim(),
      email: $("profEmail").value.trim(),
      phone: $("profPhone").value.trim(),
      role: $("profRole").value.trim(),
      license: $("profLicense").value.trim(),
      dept: $("profDept").value.trim(),
      avatar: profile.avatar || ""
    };
    UGS.profile.save(payload).then(function (saved) {
      profile = saved;
      sync();
      UGS.ui.toast("Perfil clínico atualizado com sucesso!");
    }).catch(function (err) {
      UGS.ui.toast(err.message, true);
    });
  });

  $("profileAvatarInput").addEventListener("change", function (e) {
    UGS.compressImage(e.target.files[0], 240, function (dataUrl) {
      profile.avatar = dataUrl;
      UGS.profile.save(profile).then(function (saved) {
        profile = saved;
        sync();
        UGS.ui.toast("Foto de perfil atualizada!");
      }).catch(function (err) {
        UGS.ui.toast(err.message, true);
      });
    });
  });

  $("removeAvatarBtn").addEventListener("click", function () {
    profile.avatar = "";
    UGS.profile.save(profile).then(function (saved) {
      profile = saved;
      sync();
      UGS.ui.toast("Foto removida.");
    }).catch(function (err) {
      UGS.ui.toast(err.message, true);
    });
  });

  sync();
});
