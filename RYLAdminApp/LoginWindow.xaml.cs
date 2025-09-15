using Newtonsoft.Json.Linq;
using System;
using System.Collections.Generic;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows;

namespace RYLAdminApp
{
    public partial class LoginWindow : Window
    {
        public LoginWindow()
        {
            InitializeComponent();
        }

        private async void BtnAdminLogin_Click(object sender, RoutedEventArgs e)
        {
            string account = txtAdminAccount.Text.Trim();
            string password = txtAdminPassword.Password.Trim();

            if (string.IsNullOrEmpty(account) || string.IsNullOrEmpty(password))
            {
                MessageBox.Show("Please enter admin account and password.");
                return;
            }

            // Disable button during login
            btnAdminLogin.IsEnabled = false;
            lblStatus.Text = "Logging in...";

            var content = new FormUrlEncodedContent(new[]
            {
                new KeyValuePair<string, string>("account", account),
                new KeyValuePair<string, string>("password", password)
            });

            try
            {
                var response = await ApiClient.Client.PostAsync("admin_login.php", content);
                var body = await response.Content.ReadAsStringAsync();

                if (!body.TrimStart().StartsWith("{"))
                {
                    lblStatus.Text = "Invalid server response: " + body;
                    return;
                }

                var json = JObject.Parse(body);

                if (json["success"]?.ToObject<bool>() == true)
                {
                    // Store credentials for use in MainWindow
                    AdminCredentials.Account = account;
                    AdminCredentials.Password = password;

                    var main = new MainWindow();
                    main.Show();
                    this.Close();
                }
                else
                {
                    lblStatus.Text = json["message"]?.ToString() ?? "Login failed";
                }
            }
            catch (HttpRequestException ex)
            {
                lblStatus.Text = "Network error: " + ex.Message;
            }
            catch (TaskCanceledException)
            {
                lblStatus.Text = "Request timeout. Please check your connection.";
            }
            catch (Exception ex)
            {
                lblStatus.Text = "Error: " + ex.Message;
            }
            finally
            {
                btnAdminLogin.IsEnabled = true;
            }
        }
    }

    // Static class to store admin credentials
    public static class AdminCredentials
    {
        public static string Account { get; set; }
        public static string Password { get; set; }
    }
}