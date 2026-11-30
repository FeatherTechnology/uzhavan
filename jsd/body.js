function getCurrentPage() {
  const urlParams = new URLSearchParams(window.location.search);

  return (
    urlParams.get("page") || localStorage.getItem("currentPage") || "home_page"
  );
}

$(document).ready(function () {
  $.post(
    "api/base_api/getSessionData.php",
    function (response) {
      if (response != null) {
        $("#search_screens").click(function () {
          let search_input = $("#search_input_").val();

          if (search_input != "") {
            $.post(
              "api/base_api/getScreens.php",
              { search_input },
              function (response) {
                let append = "";

                $.each(response, function (index, val) {
                  if (val.display_name != undefined) {
                    append +=
                      "<li class='dropdown-contents'>" +
                      "<a href='" +
                      val.module_name +
                      "'>" +
                      val.display_name +
                      "</a></li>";
                  }
                });

                $("#search_ul").empty().append(append);
              },
              "json",
            );
          }
        });

        getPageHeaderName();

        getHeaderUserName();

        getBodyContentPage();
      } else {
        window.location.href = "index.php";
      }
    },
    "json",
  );
});

function getPageHeaderName() {
  const current_page = getCurrentPage();

  $.post(
    "api/base_api/getPageHeaderName.php",
    {
      current_page: current_page,
    },
    function (response) {
      if (response.length != 0) {
        $("#pageHeaderName").text(" - " + response.sub_menu);
      }
    },
    "json",
  );
}

function getHeaderUserName() {
  $.post(
    "api/base_api/getHeaderUserName.php",
    function (response) {
      $(".show-username").html(response.user_name);
    },
    "json",
  );
}

function getBodyContentPage() {
  const current_page = getCurrentPage();

  $.post(
    "api/base_api/getBodyContentPage.php",
    {
      current_page: current_page,
    },
    function (response) {
      $("#main-container").html(response);

      if ($("#main-container").find(".error").length > 0) {
        $("#pageHeaderName").text("");
      }

      $.post(
        "api/base_api/getCurrentJs.php",
        {
          current_page: current_page,
        },
        function (response) {
          if (response) {
            $("footer").append(
              $("<script>", {
                type: "text/javascript",
                src: response,
              }),
            );
          }
        },
      );
    },
  );
}
